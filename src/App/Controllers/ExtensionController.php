<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Infrastructure\Security\AuditLogService;
use Jezebel\Infrastructure\Validation\ValidatorInterface;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ExtensionController
{
    private string $pjsipFile;

    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig,
        private PDO $pdo,
        private AuditLogService $auditLog,
        private ValidatorInterface $validator
    ) {
        $settings = $this->configService->getSettings();
        $asteriskPath = $settings['asterisk']['config_path'] ?? '/etc/asterisk/';
        
        // Ensure path ends with slash
        $asteriskPath = rtrim($asteriskPath, '/') . '/';
        $this->pjsipFile = $asteriskPath . 'pjsip.conf';
        
        // If it's the default path and it doesn't exist, try to use mock
        if ($asteriskPath === '/etc/asterisk/' && !file_exists($this->pjsipFile)) {
            $mockDir = realpath(__DIR__ . '/../../../var/asterisk_mock') . '/';
            if (is_dir($mockDir)) {
                $this->pjsipFile = $mockDir . 'pjsip.conf';
            }
        }

        // For development/mocking: if still doesn't exist and we are in dev, ensure it exists in mock dir
        if (!file_exists($this->pjsipFile) && ($settings['app']['env'] ?? 'development') === 'development') {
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
        // First pass: identify endpoints
        foreach ($sections as $key => $section) {
            $data = $this->asteriskConfig->getSectionByKey($key);
            if (isset($data['type']) && $data['type'] === 'endpoint') {
                $number = $section['_name'];
                
                // We only care about numeric extensions or those with templates that suggest they are voice extensions
                $isVoiceExtension = is_numeric($number) || (
                    !empty($section['_templates']) && array_any(
                        ['template', 'voice'],
                        fn($t) => str_contains($section['_templates'], $t)
                    )
                );

                if ($isVoiceExtension) {
                    $extensions[$number] = [
                        'number' => $number,
                        'context' => $data['context'] ?? '',
                        'allow' => $data['allow'] ?? '',
                        'name' => $data['callerid'] ?? 'Extension ' . $number,
                    ];
                }
            }
        }

        // Second pass: enrich with password from auth sections
        foreach ($sections as $key => $section) {
            $data = $this->asteriskConfig->getSectionByKey($key);
            if (isset($data['type']) && $data['type'] === 'auth') {
                $number = $section['_name'];
                if (isset($extensions[$number])) {
                    $extensions[$number]['password'] = $data['password'] ?? '';
                }
            }
        }

        // Sync to DB
        foreach ($extensions as $ext) {
            $stmt = $this->pdo->prepare('INSERT OR IGNORE INTO extensions (extension, name, password, context) VALUES (:extension, :name, :password, :context)');
            $stmt->execute([
                'extension' => $ext['number'],
                'name' => $ext['name'],
                'password' => $ext['password'] ?? '',
                'context' => $ext['context']
            ]);
            
            // Sync password if it's missing in DB but present in config
            $stmt = $this->pdo->prepare('UPDATE extensions SET password = :password WHERE extension = :extension AND (password IS NULL OR password = "")');
            $stmt->execute([
                'extension' => $ext['number'],
                'password' => $ext['password'] ?? ''
            ]);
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
        $name = $data['name'] ?? 'Extension ' . $number;
        $context = $data['context'] ?? 'dg';

        $errors = $this->validator->validate($data, [
            'number' => 'required|numeric|min:2',
            'name' => 'required|min:2',
            'password' => 'required|min:6',
        ]);

        if (!empty($errors)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Validation failed: ' . implode(', ', array_merge(...array_values($errors)))];
            return $response->withHeader('Location', '/extensions/create')->withStatus(302);
        }

        // Save to DB
        $stmt = $this->pdo->prepare('INSERT INTO extensions (extension, name, password, context, advanced_data) VALUES (:extension, :name, :password, :context, :advanced)');
        $stmt->execute([
            'extension' => $number,
            'name' => $name,
            'password' => $password,
            'context' => $context,
            'advanced' => json_encode($data['advanced'] ?? [])
        ]);

        $this->asteriskConfig->load($this->pjsipFile);
        
        // Add endpoint
        $endpointData = [
            'type' => 'endpoint',
            'auth' => $number,
            'aors' => $number,
            'context' => $context,
        ];
        if (isset($data['advanced']) && is_array($data['advanced'])) {
            $endpointData = array_merge($endpointData, $data['advanced']);
        }

        $this->asteriskConfig->setSection($number . "#1", $endpointData, 'endpoint-dg-voice');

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

        $this->auditLog->log('create_extension', 'extension', $number, null, $data);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Extension $number created successfully!"];
        return $response->withHeader('Location', '/extensions')->withStatus(302);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $number = $args['number'];
        
        $stmt = $this->pdo->prepare('SELECT * FROM extensions WHERE extension = :extension');
        $stmt->execute(['extension' => $number]);
        $extensionDb = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$extensionDb) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => "Extension $number not found in database!"];
            return $response->withHeader('Location', '/extensions')->withStatus(302);
        }

        return $this->renderer->template($response, 'extensions/edit.latte', [
            'user' => $_SESSION['user'],
            'extension' => [
                'number' => $extensionDb['extension'],
                'name' => $extensionDb['name'],
                'context' => $extensionDb['context'],
                'password' => $extensionDb['password'],
                'advanced' => json_decode($extensionDb['advanced_data'] ?? '[]', true)
            ],
            'isNew' => false
        ]);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $number = $args['number'];
        $data = $request->getParsedBody();
        $password = $data['password'];
        $name = $data['name'] ?? 'Extension ' . $number;
        $context = $data['context'] ?? 'dg';
        $advanced = $data['advanced'] ?? [];

        // Update DB
        $stmt = $this->pdo->prepare('UPDATE extensions SET name = :name, password = :password, context = :context, advanced_data = :advanced WHERE extension = :extension');
        $stmt->execute([
            'extension' => $number,
            'name' => $name,
            'password' => $password,
            'context' => $context,
            'advanced' => json_encode($advanced)
        ]);

        $this->asteriskConfig->load($this->pjsipFile);
        $sections = $this->asteriskConfig->getFullSections();
        
        foreach ($sections as $key => $section) {
            if ($section['_name'] === $number) {
                $sectionData = $this->asteriskConfig->getSectionByKey($key);
                if (isset($sectionData['type'])) {
                    if ($sectionData['type'] === 'endpoint') {
                        $sectionData['context'] = $context;
                        // Merge advanced settings
                        foreach ($advanced as $k => $v) {
                            $sectionData[$k] = $v;
                        }
                        $this->asteriskConfig->setSection($key, $sectionData, $section['_templates']);
                    } elseif ($sectionData['type'] === 'auth') {
                        $sectionData['password'] = $password;
                        $this->asteriskConfig->setSection($key, $sectionData, $section['_templates']);
                    }
                }
            }
        }

        $this->asteriskConfig->save($this->pjsipFile);

        $this->auditLog->log('update_extension', 'extension', $number, null, $data);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Extension $number updated successfully!"];
        return $response->withHeader('Location', '/extensions')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $number = $args['number'];

        // Delete from DB
        $stmt = $this->pdo->prepare('DELETE FROM extensions WHERE extension = :extension');
        $stmt->execute(['extension' => $number]);
        
        $pjsipPath = $this->pjsipFile;

        $this->asteriskConfig->load($pjsipPath);
        $sections = $this->asteriskConfig->getFullSections();
        
        $toRemove = [];
        foreach ($sections as $key => $section) {
            if ($section['_name'] === $number) {
                $toRemove[] = $key;
            }
        }

        if (empty($toRemove)) {
             // Fallback to searching by key if name doesn't match exactly (e.g. if it has # suffixes)
             foreach ($sections as $key => $section) {
                 if (str_starts_with($key, $number . '#') || $key === $number) {
                     $toRemove[] = $key;
                 }
             }
        }

        foreach ($toRemove as $key) {
            $this->asteriskConfig->removeSection($key);
        }
        
        $this->asteriskConfig->save($this->pjsipFile);

        $this->auditLog->log('delete_extension', 'extension', $number);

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
