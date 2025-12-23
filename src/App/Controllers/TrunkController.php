<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class TrunkController
{
    private string $pjsipFile;

    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->pjsipFile = $asteriskPath . 'pjsip.conf';
        
        if (!file_exists($this->pjsipFile)) {
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
            if (!is_dir($mockDir)) {
                mkdir($mockDir, 0777, true);
            }
            $this->pjsipFile = $mockDir . 'pjsip.conf';
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $this->asteriskConfig->load($this->pjsipFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        $trunks = [];
        foreach ($sections as $key => $section) {
            $data = $this->asteriskConfig->getSectionByKey($key);
            if (isset($data['type']) && $data['type'] === 'registration') {
                $trunks[$section['_name']] = [
                    'name' => $section['_name'],
                    'server' => $data['server_uri'] ?? '',
                    'client' => $data['client_uri'] ?? '',
                ];
            }
        }

        return $this->renderer->template($response, 'trunks/index.latte', [
            'user' => $_SESSION['user'],
            'trunks' => $trunks,
            'flash' => $this->getFlash()
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'trunks/edit.latte', [
            'user' => $_SESSION['user'],
            'trunk' => null,
            'isNew' => true
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $name = $data['name'];
        $host = $data['host'];
        $username = $data['username'];
        $password = $data['password'];

        $this->asteriskConfig->load($this->pjsipFile);
        
        // Registration
        $this->asteriskConfig->setSection($name . "-reg#1", [
            'type' => 'registration',
            'outbound_auth' => $name . "-auth",
            'server_uri' => "sip:$host",
            'client_uri' => "sip:$username@$host",
            'contact_user' => $username,
            'retry_interval' => '60'
        ]);

        // Auth
        $this->asteriskConfig->setSection($name . "-auth#1", [
            'type' => 'auth',
            'auth_type' => 'userpass',
            'password' => $password,
            'username' => $username
        ]);

        // AOR
        $this->asteriskConfig->setSection($name . "#1", [
            'type' => 'aor',
            'contact' => "sip:$host"
        ]);

        // Endpoint
        $this->asteriskConfig->setSection($name . "#2", [
            'type' => 'endpoint',
            'context' => 'from-trunk',
            'disallow' => 'all',
            'allow' => 'ulaw,alaw',
            'outbound_auth' => $name . "-auth",
            'aors' => $name,
            'direct_media' => 'no'
        ]);

        // Identify
        $this->asteriskConfig->setSection($name . "#3", [
            'type' => 'identify',
            'endpoint' => $name,
            'match' => $host
        ]);

        $this->asteriskConfig->save($this->pjsipFile);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Trunk $name created successfully!"];
        return $response->withHeader('Location', '/trunks')->withStatus(302);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];
        $this->asteriskConfig->load($this->pjsipFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        $reg = null;
        $auth = null;

        foreach ($sections as $key => $section) {
            if ($section['_name'] === $name . "-reg" || $section['_name'] === $name) {
                $data = $this->asteriskConfig->getSectionByKey($key);
                if (isset($data['type'])) {
                    if ($data['type'] === 'registration') $reg = $data;
                }
            }
            if ($section['_name'] === $name . "-auth") {
                $auth = $this->asteriskConfig->getSectionByKey($key);
            }
        }

        if (!$reg) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => "Trunk $name not found!"];
            return $response->withHeader('Location', '/trunks')->withStatus(302);
        }

        return $this->renderer->template($response, 'trunks/edit.latte', [
            'user' => $_SESSION['user'],
            'trunk' => [
                'name' => $name,
                'host' => str_replace('sip:', '', $reg['server_uri'] ?? ''),
                'username' => $auth['username'] ?? '',
                'password' => $auth['password'] ?? ''
            ],
            'isNew' => false
        ]);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        // Re-use store logic for update but we might want to be careful about not losing extra settings
        // For simplicity in this task, we overwrite.
        return $this->store($request, $response);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];
        $this->asteriskConfig->load($this->pjsipFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        foreach ($sections as $key => $section) {
            if (str_starts_with($section['_name'], $name)) {
                $this->asteriskConfig->removeSection($key);
            }
        }
        
        $this->asteriskConfig->save($this->pjsipFile);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Trunk $name deleted successfully!"];
        return $response->withHeader('Location', '/trunks')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
