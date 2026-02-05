<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class RouteController
{
    private string $extensionsFile;

    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AsteriskConfig $asteriskConfig,
        private PDO $pdo
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->extensionsFile = $asteriskPath . 'extensions.conf';
        
        if (!file_exists($this->extensionsFile)) {
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
            if (!is_dir($mockDir)) {
                mkdir($mockDir, 0777, true);
            }
            $this->extensionsFile = $mockDir . 'extensions.conf';
            if (!file_exists($this->extensionsFile)) {
                file_put_contents($this->extensionsFile, "[from-trunk]\nexten => _X.,1,Dial(PJSIP/6001)\n\n[from-internal]\nexten => _0X.,1,Dial(PJSIP/\${EXTEN:1}@myprovider)\n");
            }
        }
    }

    public function indexInbound(Request $request, Response $response): Response
    {
        $this->asteriskConfig->load($this->extensionsFile);
        $sections = $this->asteriskConfig->getSections();
        
        $routes = [];
        // Look for common inbound contexts
        $inboundContexts = ['zadarma-in', 'from-fonial', 'dg', 'from-trunk'];
        
        foreach ($sections as $key => $data) {
            $name = explode('#', $key)[0];
            if (in_array($name, $inboundContexts)) {
                if (isset($data['exten'])) {
                    $extens = is_array($data['exten']) ? $data['exten'] : [$data['exten']];
                    foreach ($extens as $v) {
                        $routes[] = array_merge($this->parseExten($v), ['context' => $name]);
                    }
                }
            }
        }

        return $this->renderer->template($response, 'routes/inbound.latte', [
            'user' => $_SESSION['user'],
            'routes' => $routes,
            'flash' => $this->getFlash()
        ]);
    }

    public function indexOutbound(Request $request, Response $response): Response
    {
        $this->asteriskConfig->load($this->extensionsFile);
        $sections = $this->asteriskConfig->getSections();
        
        $routes = [];
        // Look for contexts that have outgoing patterns (usually start with _ and dial a trunk)
        // Or specific internal contexts
        $outboundContexts = ['dg', 'from-internal'];
        
        foreach ($sections as $key => $data) {
            $name = explode('#', $key)[0];
            if (in_array($name, $outboundContexts)) {
                if (isset($data['exten'])) {
                    $extens = is_array($data['exten']) ? $data['exten'] : [$data['exten']];
                    foreach ($extens as $v) {
                        $route = $this->parseExten($v);
                        // Filter for outgoing (heuristic: Dial PJSIP/...@trunk)
                        if (str_contains($route['destination'], '@') || str_starts_with($route['pattern'], '_')) {
                            $routes[] = array_merge($route, ['context' => $name]);
                        }
                    }
                }
            }
        }

        return $this->renderer->template($response, 'routes/outbound.latte', [
            'user' => $_SESSION['user'],
            'routes' => $routes,
            'flash' => $this->getFlash()
        ]);
    }

    private function parseExten(string $exten): array
    {
        // exten => pattern,priority,application(args)
        // Asterisk allows spaces around =>
        $parts = explode(',', $exten);
        return [
            'pattern' => trim($parts[0] ?? ''),
            'priority' => trim($parts[1] ?? ''),
            'destination' => trim($parts[2] ?? '')
        ];
    }

    public function createInbound(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'routes/edit_inbound.latte', [
            'user' => $_SESSION['user'],
            'route' => null,
            'isNew' => true
        ]);
    }

    public function storeInbound(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $pattern = $data['pattern'];
        $destination = $data['destination'];
        $context = $data['context'] ?? 'dg';

        $this->asteriskConfig->load($this->extensionsFile);
        $fullSections = $this->asteriskConfig->getFullSections();
        
        $targetKey = null;
        foreach ($fullSections as $key => $section) {
            if ($section['_name'] === $context) {
                $targetKey = $key;
                break;
            }
        }

        if (!$targetKey) {
            $targetKey = $context . "#1";
            $sectionData = [];
        } else {
            $sectionData = $this->asteriskConfig->getSectionByKey($targetKey);
        }
        
        $newExten = "$pattern,1,$destination";
        
        if (isset($sectionData['exten'])) {
            if (is_array($sectionData['exten'])) {
                $sectionData['exten'][] = $newExten;
            } else {
                $sectionData['exten'] = [$sectionData['exten'], $newExten];
            }
        } else {
            $sectionData['exten'] = $newExten;
        }

        $this->asteriskConfig->setSection($targetKey, $sectionData);
        $this->asteriskConfig->save($this->extensionsFile);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Inbound route created successfully!"];
        return $response->withHeader('Location', '/inbound')->withStatus(302);
    }

    public function createOutbound(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'routes/edit_outbound.latte', [
            'user' => $_SESSION['user'],
            'route' => null,
            'isNew' => true
        ]);
    }

    public function storeOutbound(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $pattern = $data['pattern'];
        $destination = $data['destination'];
        $context = $data['context'] ?? 'dg';

        $this->asteriskConfig->load($this->extensionsFile);
        $fullSections = $this->asteriskConfig->getFullSections();
        
        $targetKey = null;
        foreach ($fullSections as $key => $section) {
            if ($section['_name'] === $context) {
                $targetKey = $key;
                break;
            }
        }

        if (!$targetKey) {
            $targetKey = $context . "#1";
            $sectionData = [];
        } else {
            $sectionData = $this->asteriskConfig->getSectionByKey($targetKey);
        }
        
        $newExten = "$pattern,1,$destination";
        
        if (isset($sectionData['exten'])) {
            if (is_array($sectionData['exten'])) {
                $sectionData['exten'][] = $newExten;
            } else {
                $sectionData['exten'] = [$sectionData['exten'], $newExten];
            }
        } else {
            $sectionData['exten'] = $newExten;
        }

        $this->asteriskConfig->setSection($targetKey, $sectionData);
        $this->asteriskConfig->save($this->extensionsFile);

        $_SESSION['flash'] = ['type' => 'success', 'message' => "Outbound route created successfully!"];
        return $response->withHeader('Location', '/outbound')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    public function exportInbound(Request $request, Response $response): Response
    {
        $this->asteriskConfig->load($this->extensionsFile);
        $config = $this->asteriskConfig->readConfig('extensions.conf');
        
        $csv = "did,destination,description\n";
        $inboundContexts = ['zadarma-in', 'from-fonial', 'dg', 'from-trunk'];
        
        foreach ($config as $context) {
            if (in_array($context['_name'], $inboundContexts)) {
                foreach ($context as $key => $value) {
                    if (str_starts_with($key, 'exten')) {
                        $parts = explode(',', $value, 3);
                        $did = trim($parts[0]);
                        $dest = trim($parts[2] ?? '');
                        $csv .= sprintf("%s,\"%s\",\n", $did, str_replace('"', '""', $dest));
                    }
                }
            }
        }

        $response->getBody()->write($csv);
        return $response
            ->withHeader('Content-Type', 'text/csv')
            ->withHeader('Content-Disposition', 'attachment; filename="inbound_routes.csv"');
    }

    public function importInbound(Request $request, Response $response): Response
    {
        $uploadedFiles = $request->getUploadedFiles();
        $file = $uploadedFiles['file'] ?? null;

        if (!$file || $file->getError() !== UPLOAD_ERR_OK) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Failed to upload file'];
            return $response->withHeader('Location', '/inbound')->withStatus(302);
        }

        $content = (string)$file->getStream();
        $lines = explode("\n", $content);
        $header = str_getcsv(array_shift($lines));
        
        $this->asteriskConfig->load($this->extensionsFile);
        $count = 0;
        
        // Use 'dg' as default inbound context for imports
        $context = 'dg';
        $sectionData = $this->asteriskConfig->getSection($context) ?: ['exten' => []];
        if (!isset($sectionData['exten'])) $sectionData['exten'] = [];

        foreach ($lines as $line) {
            if (empty(trim($line))) continue;
            $fields = str_getcsv($line);
            if (count($fields) < count($header)) continue;
            $data = array_combine($header, $fields);
            
            $did = $data['did'];
            $dest = $data['destination'];
            
            $sectionData['exten'][] = "$did,1,$dest";
            $count++;
        }

        $this->asteriskConfig->setSection($context, $sectionData);
        $this->asteriskConfig->save($this->extensionsFile);
        
        $_SESSION['flash'] = ['type' => 'success', 'message' => "Imported $count inbound routes successfully"];
        return $response->withHeader('Location', '/inbound')->withStatus(302);
    }
}
