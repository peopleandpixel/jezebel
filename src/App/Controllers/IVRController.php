<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\IVR\IVRCompiler;
use Jezebel\Core\IVR\IVRService;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Core\Asterisk\AsteriskManager;
use PAMI\Message\Action\ReloadAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class IVRController
{
    private string $extensionsFile;

    public function __construct(
        private IVRService $ivrService,
        private TemplateRenderer $renderer,
        private IVRCompiler $ivrCompiler,
        private ConfigService $configService,
        private AsteriskConfig $asteriskConfig,
        private AsteriskManager $asteriskManager
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->extensionsFile = $asteriskPath . 'extensions.conf';
        
        if (!file_exists($this->extensionsFile)) {
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
            $this->extensionsFile = $mockDir . 'extensions.conf';
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $ivrs = $this->ivrService->getAll($tenantId);
        return $this->renderer->template($response, 'ivr/index.latte', [
            'user' => $_SESSION['user'],
            'ivrs' => $ivrs,
            'flash' => $this->getFlash()
        ]);
    }

    public function create(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'ivr/builder.latte', [
            'user' => $_SESSION['user'],
            'ivr' => null,
            'isNew' => true
        ]);
    }

    public function edit(Request $request, Response $response, array $args): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $ivr = $this->ivrService->findById((int)$args['id'], $tenantId);
        if (!$ivr) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'IVR not found'];
            return $response->withHeader('Location', '/ivrs')->withStatus(302);
        }

        return $this->renderer->template($response, 'ivr/builder.latte', [
            'user' => $_SESSION['user'],
            'ivr' => $ivr,
            'isNew' => false
        ]);
    }

    public function store(Request $request, Response $response): Response
    {
        $tenantId = $_SESSION['user']['tenant_id'] ?? null;
        $data = $request->getParsedBody();
        $builderData = json_decode($data['builder_data'], true);
        
        $id = $this->ivrService->save([
            'id' => isset($data['id']) && $data['id'] !== '' ? (int)$data['id'] : null,
            'name' => $data['name'],
            'description' => $data['description'],
            'builder_data' => $data['builder_data'],
            'is_enabled' => isset($data['is_enabled'])
        ], $tenantId);

        // Compile IVR to dialplan
        $compiledDialplan = $this->ivrCompiler->compile($builderData, $data['name']);
        
        // Save to extensions.conf
        if (!empty($compiledDialplan)) {
            $this->asteriskConfig->load($this->extensionsFile);
            
            $sectionData = ['exten' => []];
            foreach ($compiledDialplan as $exten => $lines) {
                foreach ($lines as $idx => $line) {
                    if (empty(trim($line))) continue;
                    
                    if ($idx === 0) {
                        $sectionData['exten'][] = "$exten,1,$line";
                    } else {
                        // Check if the line already contains 'same => n'
                        if (str_starts_with($line, 'same => n')) {
                            // Extract just the part after 'same => n'
                            $part = trim(substr($line, 9));
                            // If it starts with a label like (label), it should be handled
                            $sectionData['exten'][] = "$exten,same => n$part";
                        } else {
                            $sectionData['exten'][] = "$exten,n,$line";
                        }
                    }
                }
            }
            
            $this->asteriskConfig->setSection($data['name'], $sectionData);
            $this->asteriskConfig->save($this->extensionsFile);

            // Reload dialplan
            try {
                $this->asteriskManager->sendAction(new ReloadAction('dialplan'));
            } catch (\Exception $e) {
                // Ignore reload errors if Asterisk is not running
            }
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'IVR saved and dialplan generated successfully'];
        return $response->withHeader('Location', '/ivrs')->withStatus(302);
    }

    public function delete(Request $request, Response $response, array $args): Response
    {
        $this->ivrService->delete((int)$args['id']);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'IVR deleted successfully'];
        return $response->withHeader('Location', '/ivrs')->withStatus(302);
    }

    private function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }
}
