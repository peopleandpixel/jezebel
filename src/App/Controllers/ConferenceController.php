<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Core\Asterisk\AsteriskManager;
use PAMI\Message\Action\ReloadAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ConferenceController
{
    private string $confFile;

    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig,
        private AsteriskManager $asteriskManager
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->confFile = $asteriskPath . 'confbridge.conf';
        
        if (!file_exists($this->confFile)) {
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
            $this->confFile = $mockDir . 'confbridge.conf';
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $this->asteriskConfig->load($this->confFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        $conferences = [];
        foreach ($sections as $key => $section) {
            $data = $this->asteriskConfig->getSectionByKey($key);
            if (isset($data['type']) && $data['type'] === 'bridge') {
                $conferences[] = [
                    'name' => $section['_name'],
                    'max_members' => $data['max_members'] ?? 'unlimited',
                    'record_conference' => $data['record_conference'] ?? 'no',
                ];
            }
        }

        return $this->renderer->template($response, 'conferences/index.latte', [
            'user' => $_SESSION['user'],
            'conferences' => $conferences,
            'flash' => $this->getFlash()
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'conferences/edit.latte', [
            'user' => $_SESSION['user'],
            'conference' => null,
            'isNew' => true
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];
        $this->asteriskConfig->load($this->confFile);
        $conference = $this->asteriskConfig->getSection($name);

        if (!$conference) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => "Conference $name not found!"];
            return $response->withHeader('Location', '/conferences')->withStatus(302);
        }

        return $this->renderer->template($response, 'conferences/edit.latte', [
            'user' => $_SESSION['user'],
            'conference' => array_merge(['name' => $name], $conference),
            'isNew' => false
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $name = $data['name'];
        
        $this->asteriskConfig->load($this->confFile);
        
        $this->asteriskConfig->setSection($name, [
            'type' => 'bridge',
            'max_members' => $data['max_members'],
            'record_conference' => $data['record_conference'],
            'wait_marked' => $data['wait_marked'] ?? 'no',
            'music_on_hold_when_empty' => $data['moh_when_empty'] ?? 'yes',
        ]);

        // Also add a default user profile if not exists
        if (!$this->asteriskConfig->getSection('default_user')) {
             $this->asteriskConfig->setSection('default_user', [
                 'type' => 'user',
                 'music_on_hold_when_empty' => 'yes',
                 'announce_user_count' => 'yes',
             ]);
        }

        $this->asteriskConfig->save($this->confFile);

        try {
            $this->asteriskManager->sendAction(new ReloadAction('confbridge'));
        } catch (\Exception $e) {
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Conference $name saved successfully!"];
        return $response->withHeader('Location', '/conferences')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];
        $this->asteriskConfig->load($this->confFile);
        $this->asteriskConfig->removeSection($name);
        $this->asteriskConfig->save($this->confFile);

        try {
            $this->asteriskManager->sendAction(new ReloadAction('confbridge'));
        } catch (\Exception $e) {
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Conference $name deleted successfully!"];
        return $response->withHeader('Location', '/conferences')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
