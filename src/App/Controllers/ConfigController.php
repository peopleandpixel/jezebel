<?php

namespace Jezebel\App\Controllers;

use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ConfigController
{
    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer
    ) {
    }

    public function showConfig(Request $request, Response $response): Response
    {
        $settings = $this->configService->getSettings();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $this->renderer->template($response, 'config.latte', [
            'user' => $_SESSION['user'],
            'settings' => $settings,
            'flash' => $flash
        ]);
    }

    public function saveConfig(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $settings = $this->configService->getSettings();

        // Update settings based on form data
        // We structure the form to match the config array structure
        
        if (isset($data['app'])) {
            $settings['app']['env'] = $data['app']['env'] ?? $settings['app']['env'];
            $settings['app']['debug'] = isset($data['app']['debug']);
        }

        if (isset($data['asterisk'])) {
            if (isset($data['asterisk']['ami'])) {
                foreach ($data['asterisk']['ami'] as $key => $value) {
                    $settings['asterisk']['ami'][$key] = $value;
                }
            }
            if (isset($data['asterisk']['cdr_db'])) {
                foreach ($data['asterisk']['cdr_db'] as $key => $value) {
                    $settings['asterisk']['cdr_db'][$key] = $value;
                }
            }
            if (isset($data['asterisk']['ari'])) {
                foreach ($data['asterisk']['ari'] as $key => $value) {
                    $settings['asterisk']['ari'][$key] = $value;
                }
            }
        }

        $this->configService->saveSettings($settings);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Settings saved successfully!'];
        
        return $response->withHeader('Location', '/config')->withStatus(302);
    }
}
