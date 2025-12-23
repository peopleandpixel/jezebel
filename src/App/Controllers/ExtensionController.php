<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ExtensionController
{
    private string $pjsipFile;

    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->pjsipFile = $asteriskPath . 'pjsip.conf';
        
        // For development/mocking if file doesn't exist
        if (!file_exists($this->pjsipFile)) {
            // Ensure directory exists or use a local mock for now if it's a dev env
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
            if (!is_dir($mockDir)) {
                mkdir($mockDir, 0777, true);
            }
            $this->pjsipFile = $mockDir . 'pjsip.conf';
            if (!file_exists($this->pjsipFile)) {
                file_put_contents($this->pjsipFile, "[6001]\ntype=endpoint\nauth=6001\naors=6001\ncontext=from-internal\ndisallow=all\nallow=ulaw\n\n[6001]\ntype=auth\nauth_type=userpass\npassword=6001\nusername=6001\n\n[6001]\ntype=aor\nmax_contacts=1\n");
            }
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $this->asteriskConfig->load($this->pjsipFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        $extensions = [];
        foreach ($sections as $key => $section) {
            $data = $this->asteriskConfig->getSectionByKey($key);
            if (isset($data['type']) && $data['type'] === 'endpoint' && !empty($section['_templates'])) {
                // Heuristic: endpoints with templates are likely extensions, not trunks
                // Or check context
                if (str_contains($section['_templates'], 'template')) {
                     $extensions[$section['_name']] = [
                        'number' => $section['_name'],
                        'context' => $data['context'] ?? '',
                        'allow' => $data['allow'] ?? '',
                    ];
                }
            }
        }

        // Alternative heuristic: if name is numeric
        foreach ($sections as $key => $section) {
            $data = $this->asteriskConfig->getSectionByKey($key);
            if (isset($data['type']) && $data['type'] === 'endpoint' && is_numeric($section['_name'])) {
                $extensions[$section['_name']] = [
                    'number' => $section['_name'],
                    'context' => $data['context'] ?? '',
                    'allow' => $data['allow'] ?? '',
                ];
            }
        }

        return $this->renderer->template($response, 'extensions/index.latte', [
            'user' => $_SESSION['user'],
            'extensions' => $extensions
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'extensions/edit.latte', [
            'user' => $_SESSION['user'],
            'extension' => null,
            'isNew' => true
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $number = $data['number'];
        $password = $data['password'];
        $context = $data['context'] ?? 'dg';

        $this->asteriskConfig->load($this->pjsipFile);
        
        // Add endpoint
        $this->asteriskConfig->setSection($number . "#1", [
            'type' => 'endpoint',
            'auth' => $number,
            'aors' => $number,
            'context' => $context,
        ], 'endpoint-dg-voice');

        // Add auth
        $this->asteriskConfig->setSection($number . "#2", [
            'type' => 'auth',
            'auth_type' => 'userpass',
            'password' => $password,
            'username' => $number
        ], 'auth-userpass');

        // Add AOR
        $this->asteriskConfig->setSection($number . "#3", [
            'type' => 'aor',
        ], 'aor-default');

        $this->asteriskConfig->save($this->pjsipFile);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Extension $number created successfully!"];
        return $response->withHeader('Location', '/extensions')->withStatus(302);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $number = $args['number'];
        $this->asteriskConfig->load($this->pjsipFile);
        
        $sections = $this->asteriskConfig->getFullSections();
        $endpoint = null;
        $auth = null;

        foreach ($sections as $key => $section) {
            if ($section['_name'] === $number) {
                $data = $this->asteriskConfig->getSectionByKey($key);
                if (isset($data['type'])) {
                    if ($data['type'] === 'endpoint') $endpoint = $data;
                    if ($data['type'] === 'auth') $auth = $data;
                }
            }
        }

        if (!$endpoint) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => "Extension $number not found!"];
            return $response->withHeader('Location', '/extensions')->withStatus(302);
        }

        return $this->renderer->template($response, 'extensions/edit.latte', [
            'user' => $_SESSION['user'],
            'extension' => [
                'number' => $number,
                'context' => $endpoint['context'] ?? '',
                'password' => $auth['password'] ?? ''
            ],
            'isNew' => false
        ]);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $number = $args['number'];
        $data = $request->getParsedBody();
        $password = $data['password'];
        $context = $data['context'] ?? 'dg';

        $this->asteriskConfig->load($this->pjsipFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        foreach ($sections as $key => $section) {
            if ($section['_name'] === $number) {
                $sectionData = $this->asteriskConfig->getSectionByKey($key);
                if (isset($sectionData['type'])) {
                    if ($sectionData['type'] === 'endpoint') {
                        $sectionData['context'] = $context;
                        $this->asteriskConfig->setSection($key, $sectionData, $section['_templates']);
                    } elseif ($sectionData['type'] === 'auth') {
                        $sectionData['password'] = $password;
                        $this->asteriskConfig->setSection($key, $sectionData, $section['_templates']);
                    }
                }
            }
        }

        $this->asteriskConfig->save($this->pjsipFile);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Extension $number updated successfully!"];
        return $response->withHeader('Location', '/extensions')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $number = $args['number'];
        $this->asteriskConfig->load($this->pjsipFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        foreach ($sections as $key => $section) {
            if ($section['_name'] === $number) {
                $this->asteriskConfig->removeSection($key);
            }
        }
        
        $this->asteriskConfig->save($this->pjsipFile);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Extension $number deleted successfully!"];
        return $response->withHeader('Location', '/extensions')->withStatus(302);
    }

    public function export(Request $request, Response $response): Response
    {
        $this->asteriskConfig->load($this->pjsipFile);
        $sections = $this->asteriskConfig->readConfig('pjsip.conf');
        
        $csv = "extension,name,password,context\n";
        foreach ($sections as $data) {
            if (isset($data['auth_type']) && $data['auth_type'] === 'userpass') {
                $name = $data['_name'];
                $csv .= sprintf(
                    "%s,%s,%s,%s\n",
                    $name,
                    $data['callerid'] ?? $name,
                    $data['password'] ?? '',
                    $data['context'] ?? 'from-internal'
                );
            }
        }

        $response->getBody()->write($csv);
        return $response
            ->withHeader('Content-Type', 'text/csv')
            ->withHeader('Content-Disposition', 'attachment; filename="extensions.csv"');
    }

    public function import(Request $request, Response $response): Response
    {
        $uploadedFiles = $request->getUploadedFiles();
        $file = $uploadedFiles['file'] ?? null;

        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Failed to upload file'];
            return $response->withHeader('Location', '/extensions')->withStatus(302);
        }

        $content = (string)$file->getStream();
        $lines = explode("\n", $content);
        $header = str_getcsv(array_shift($lines));
        
        $this->asteriskConfig->load($this->pjsipFile);
        $count = 0;
        
        foreach ($lines as $line) {
            if (empty(trim($line))) continue;
            $fields = str_getcsv($line);
            if (count($fields) < count($header)) continue;
            $data = array_combine($header, $fields);
            
            $extension = $data['extension'];
            // Simple import - adding endpoint, auth, aor
            $this->asteriskConfig->setSection($extension, [
                'type' => 'endpoint',
                'context' => $data['context'] ?? 'from-internal',
                'disallow' => 'all',
                'allow' => 'ulaw,alaw',
                'auth' => $extension,
                'aors' => $extension,
                'callerid' => $data['name'] ?? $extension,
                'auth_type' => 'userpass',
                'password' => $data['password'] ?? 'pass123'
            ]);
            // Also need auth and aor sections for PJSIP
            $this->asteriskConfig->setSection($extension, [
                'type' => 'auth',
                'auth_type' => 'userpass',
                'username' => $extension,
                'password' => $data['password'] ?? 'pass123'
            ]);
            $this->asteriskConfig->setSection($extension, [
                'type' => 'aor',
                'max_contacts' => '1'
            ]);

            $count++;
        }

        $this->asteriskConfig->save($this->pjsipFile);
        $_SESSION['flash'] = ['type' => 'success', 'message' => "Imported $count extensions successfully"];
        return $response->withHeader('Location', '/extensions')->withStatus(302);
    }
}
