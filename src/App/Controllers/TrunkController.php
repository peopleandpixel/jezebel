<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Infrastructure\Validation\ValidatorInterface;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class TrunkController
{
    private string $pjsipFile;

    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig,
        private PDO $pdo,
        private ValidatorInterface $validator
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
                $name = str_replace('-reg', '', $section['_name']);
                $trunks[$name] = [
                    'name' => $name,
                    'server' => $data['server_uri'] ?? '',
                    'client' => $data['client_uri'] ?? '',
                ];
            }
        }

        // Sync to DB if empty
        $count = $this->pdo->query('SELECT COUNT(*) FROM trunks')->fetchColumn();
        if ($count == 0 && !empty($trunks)) {
            foreach ($trunks as $trunk) {
                // Find password from auth
                $password = '';
                foreach ($sections as $key => $section) {
                    if ($section['_name'] === $trunk['name'] . '-auth') {
                        $sData = $this->asteriskConfig->getSectionByKey($key);
                        if (isset($sData['type']) && $sData['type'] === 'auth') {
                            $password = $sData['password'] ?? '';
                        }
                    }
                }
                $stmt = $this->pdo->prepare('INSERT OR IGNORE INTO trunks (name, host, username, password) VALUES (:name, :host, :username, :password)');
                $stmt->execute([
                    'name' => $trunk['name'],
                    'host' => str_replace('sip:', '', $trunk['server']),
                    'username' => str_replace('sip:', '', explode('@', $trunk['client'])[0] ?? ''),
                    'password' => $password
                ]);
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
        $advanced = $data['advanced'] ?? [];

        $errors = $this->validator->validate($data, [
            'name' => 'required|min:3',
            'host' => 'required',
            'username' => 'required',
            'password' => 'required|min:6',
        ]);

        if (!empty($errors)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Validation failed: ' . implode(', ', array_merge(...array_values($errors)))];
            return $response->withHeader('Location', '/trunks/create')->withStatus(302);
        }

        // Save to DB
        $stmt = $this->pdo->prepare('INSERT INTO trunks (name, host, username, password, advanced_data) VALUES (:name, :host, :username, :password, :advanced)');
        $stmt->execute([
            'name' => $name,
            'host' => $host,
            'username' => $username,
            'password' => $password,
            'advanced' => json_encode($advanced)
        ]);

        $this->asteriskConfig->load($this->pjsipFile);
        
        // Registration
        $regData = [
            'type' => 'registration',
            'outbound_auth' => $name . "-auth",
            'server_uri' => "sip:$host",
            'client_uri' => "sip:$username@$host",
            'contact_user' => $username,
            'retry_interval' => '60'
        ];
        // Apply advanced if they belong here
        
        $this->asteriskConfig->setSection($name . "-reg#1", $regData);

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
        $endpointData = [
            'type' => 'endpoint',
            'context' => 'from-trunk',
            'disallow' => 'all',
            'allow' => 'ulaw,alaw',
            'outbound_auth' => $name . "-auth",
            'aors' => $name,
            'direct_media' => 'no'
        ];
        // Merge advanced
        foreach ($advanced as $k => $v) {
            $endpointData[$k] = $v;
        }

        $this->asteriskConfig->setSection($name . "#2", $endpointData);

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
        
        $stmt = $this->pdo->prepare('SELECT * FROM trunks WHERE name = :name');
        $stmt->execute(['name' => $name]);
        $trunkDb = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$trunkDb) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => "Trunk $name not found in database!"];
            return $response->withHeader('Location', '/trunks')->withStatus(302);
        }

        return $this->renderer->template($response, 'trunks/edit.latte', [
            'user' => $_SESSION['user'],
            'trunk' => [
                'name' => $trunkDb['name'],
                'host' => $trunkDb['host'],
                'username' => $trunkDb['username'],
                'password' => $trunkDb['password'],
                'advanced' => json_decode($trunkDb['advanced_data'] ?? '[]', true)
            ],
            'isNew' => false
        ]);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];
        $data = $request->getParsedBody();
        $host = $data['host'];
        $username = $data['username'];
        $password = $data['password'];
        $advanced = $data['advanced'] ?? [];

        // Update DB
        $stmt = $this->pdo->prepare('UPDATE trunks SET host = :host, username = :username, password = :password, advanced_data = :advanced WHERE name = :name');
        $stmt->execute([
            'name' => $name,
            'host' => $host,
            'username' => $username,
            'password' => $password,
            'advanced' => json_encode($advanced)
        ]);

        $this->asteriskConfig->load($this->pjsipFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        foreach ($sections as $key => $section) {
            if (str_starts_with($section['_name'], $name)) {
                $sectionData = $this->asteriskConfig->getSectionByKey($key);
                if (isset($sectionData['type'])) {
                    if ($sectionData['type'] === 'registration') {
                        $sectionData['server_uri'] = "sip:$host";
                        $sectionData['client_uri'] = "sip:$username@$host";
                        $sectionData['contact_user'] = $username;
                        $this->asteriskConfig->setSection($key, $sectionData);
                    } elseif ($sectionData['type'] === 'auth') {
                        $sectionData['password'] = $password;
                        $sectionData['username'] = $username;
                        $this->asteriskConfig->setSection($key, $sectionData);
                    } elseif ($sectionData['type'] === 'aor') {
                        $sectionData['contact'] = "sip:$host";
                        $this->asteriskConfig->setSection($key, $sectionData);
                    } elseif ($sectionData['type'] === 'endpoint') {
                        foreach ($advanced as $k => $v) {
                            $sectionData[$k] = $v;
                        }
                        $this->asteriskConfig->setSection($key, $sectionData);
                    } elseif ($sectionData['type'] === 'identify') {
                        $sectionData['match'] = $host;
                        $this->asteriskConfig->setSection($key, $sectionData);
                    }
                }
            }
        }

        $this->asteriskConfig->save($this->pjsipFile);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Trunk $name updated successfully!"];
        return $response->withHeader('Location', '/trunks')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $name = $args['name'];

        // Delete from DB
        $stmt = $this->pdo->prepare('DELETE FROM trunks WHERE name = :name');
        $stmt->execute(['name' => $name]);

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
