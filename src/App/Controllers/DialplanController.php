<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class DialplanController
{
    private string $extensionsFile;

    public function __construct(
        private TemplateRenderer $renderer,
        private ConfigService $configService,
        private AsteriskConfig $asteriskConfig
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->extensionsFile = $asteriskPath . 'extensions.conf';

        // For development/mocking if file doesn't exist
        if (!file_exists($this->extensionsFile)) {
            $mockDir = __DIR__ . '/../../var/asterisk_mock/';
            $this->extensionsFile = $mockDir . 'extensions.conf';
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $contexts = [];
        $mermaid = "graph TD\n";

        if (file_exists($this->extensionsFile)) {
            $config = $this->asteriskConfig->readConfig('extensions.conf');
            foreach ($config as $context) {
                $contextName = $context['_name'];
                $mermaid .= "  subgraph $contextName\n";
                
                foreach ($context as $key => $value) {
                    if ($key === '_name') continue;
                    
                    // Simple parsing of exten => 100,1,Dial(PJSIP/100)
                    if (str_starts_with($key, 'exten')) {
                        $parts = explode(',', $value, 3);
                        $exten = trim($parts[0]);
                        $priority = trim($parts[1] ?? '1');
                        $app = trim($parts[2] ?? '');
                        
                        $nodeId = str_replace(['-', '.', '/', '@'], '_', "{$contextName}_{$exten}_{$priority}");
                        $label = "$exten ($priority): $app";
                        $mermaid .= "    $nodeId(\"$label\")\n";
                        
                        // Link to next priority if it exists (simplistic)
                        $nextPriority = (int)$priority + 1;
                        $nextNodeId = "{$contextName}_{$exten}_{$nextPriority}";
                        // We don't know if next exists here easily without pre-parsing, 
                        // but Mermaid handles missing nodes if we are careful or just list all.
                    }
                }
                $mermaid .= "  end\n";
            }
        }

        return $this->renderer->template($response, 'dialplan.latte', [
            'contexts' => $contexts,
            'mermaid' => $mermaid
        ]);
    }
}
