<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Core\Asterisk\AsteriskManager;
use PAMI\Message\Action\ReloadAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class DialplanController
{
    private string $extensionsFile;

    public function __construct(
        private TemplateRenderer $renderer,
        private ConfigService $configService,
        private AsteriskConfig $asteriskConfig,
        private AsteriskManager $asteriskManager
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->extensionsFile = $asteriskPath . 'extensions.conf';

        // For development/mocking if file doesn't exist
        if (!file_exists($this->extensionsFile)) {
            @file_put_contents($this->extensionsFile, "[general]\nstatic=yes\nwriteprotect=no\n\n[default]\n");
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $contexts = [];
        $mermaid = "graph TD\n";

        if (file_exists($this->extensionsFile)) {
            $this->asteriskConfig->load($this->extensionsFile);
            $contexts = $this->asteriskConfig->readConfig('extensions.conf');
            foreach ($contexts as $sectionKey => $context) {
                $contextName = $context['_name'];
                $mermaid .= "  subgraph \"$contextName\"\n";
                
                $lastNodeId = null;
                $lastExten = null;

                foreach ($context as $key => $value) {
                    if ($key === '_name') continue;
                    
                    if ($key === 'exten' || $key === 'same') {
                        $entries = is_array($value) ? $value : [$value];
                        foreach ($entries as $entryValue) {
                            if ($key === 'exten') {
                                // exten => extension,priority,application
                                $parts = explode(',', $entryValue, 3);
                                $exten = trim($parts[0]);
                                $priority = trim($parts[1] ?? '1');
                                $app = trim($parts[2] ?? '');
                                $lastExten = $exten;
                            } else {
                                // same => priority,application
                                $parts = explode(',', $entryValue, 2);
                                $exten = $lastExten;
                                $priority = trim($parts[0] ?? 'n');
                                $app = trim($parts[1] ?? '');
                            }
                            
                            // Generate a safe node ID
                            $nodeId = 'node_' . bin2hex(random_bytes(8));
                            $label = str_replace('"', '#quot;', "$exten ($priority): $app");
                            $mermaid .= "    $nodeId([\"$label\"])\n";
                            
                            if ($lastNodeId && ($key === 'same' || $priority !== '1')) {
                                $mermaid .= "    $lastNodeId --> $nodeId\n";
                            }
                            $lastNodeId = $nodeId;
                        }
                    }
                }
                $mermaid .= "  end\n";
            }
        }

        return $this->renderer->template($response, 'dialplan.latte', [
            'contexts' => $contexts,
            'mermaid' => $mermaid,
            'flash' => $this->getFlash()
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $context = trim($data['context'] ?? '');
        $extension = trim($data['extension'] ?? '');
        $priority = trim($data['priority'] ?? '1');
        $application = trim($data['application'] ?? '');
        $arguments = trim($data['arguments'] ?? '');

        if (empty($context) || empty($extension) || empty($application)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Context, Extension and Application are required'];
            return $response->withHeader('Location', '/dialplan')->withStatus(302);
        }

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

        $appWithArgs = $application . ($arguments !== '' ? "($arguments)" : "");
        $newExten = "$extension,$priority,$appWithArgs";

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

        try {
            $this->asteriskManager->sendAction(new ReloadAction('dialplan'));
        } catch (\Exception $e) {
            // Ignore reload errors if Asterisk is not running
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Dialplan entry saved successfully'];
        return $response->withHeader('Location', '/dialplan')->withStatus(302);
    }

    public function delete(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $context = $data['context'] ?? '';
        $entryValue = $data['entry'] ?? '';

        $this->asteriskConfig->load($this->extensionsFile);
        $fullSections = $this->asteriskConfig->getFullSections();

        $targetKey = null;
        foreach ($fullSections as $key => $section) {
            if ($section['_name'] === $context) {
                $targetKey = $key;
                break;
            }
        }

        if ($targetKey) {
            $sectionData = $this->asteriskConfig->getSectionByKey($targetKey);
            if (isset($sectionData['exten'])) {
                if (is_array($sectionData['exten'])) {
                    $sectionData['exten'] = array_values(array_filter($sectionData['exten'], fn($v) => trim($v) !== trim($entryValue)));
                } else {
                    if (trim($sectionData['exten']) === trim($entryValue)) {
                        unset($sectionData['exten']);
                    }
                }
                $this->asteriskConfig->setSection($targetKey, $sectionData);
                $this->asteriskConfig->save($this->extensionsFile);

                try {
                    $this->asteriskManager->sendAction(new ReloadAction('dialplan'));
                } catch (\Exception $e) {}
            }
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Entry deleted successfully'];
        return $response->withHeader('Location', '/dialplan')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
