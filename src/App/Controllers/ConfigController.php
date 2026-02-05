<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Auth\AuthService;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Infrastructure\Security\AuditLogService;
use Jezebel\Infrastructure\Security\TwoFactorService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ConfigController
{
    public function __construct(
        private ConfigService $configService,
        private TemplateRenderer $renderer,
        private AuthService $authService,
        private TwoFactorService $twoFactorService,
        private AuditLogService $auditLog
    ) {
    }

    public function showConfig(Request $request, Response $response): Response
    {
        $settings = $this->configService->getSettings();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        $user = $this->authService->findById($_SESSION['user']['id']);
        $twoFactorQrCode = null;
        $twoFactorSecret = null;

        if ($user && !$user->twoFactorEnabled) {
            $twoFactorSecret = $this->twoFactorService->generateSecret();
            $_SESSION['two_factor_setup_secret'] = $twoFactorSecret;
            $twoFactorQrCode = $this->twoFactorService->getQRCodeUrl($user->username, $twoFactorSecret, 'Jezebel');
        }

        return $this->renderer->template($response, 'config.latte', [
            'user' => $_SESSION['user'],
            'fullUser' => $user,
            'settings' => $settings,
            'flash' => $flash,
            'twoFactorQrCode' => $twoFactorQrCode,
            'twoFactorSecret' => $twoFactorSecret
        ]);
    }

    public function setupTwoFactor(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $code = $data['code'] ?? '';
        $secret = $_SESSION['two_factor_setup_secret'] ?? '';

        if (!$secret || !$this->twoFactorService->verifyCode($secret, $code)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid 2FA code. Please try again.'];
            return $response->withHeader('Location', '/config')->withStatus(302);
        }

        $userId = $_SESSION['user']['id'];
        $this->authService->updateTwoFactorSecret($userId, $secret);
        $this->authService->enableTwoFactor($userId, true);
        unset($_SESSION['two_factor_setup_secret']);

        $this->auditLog->log('enable_2fa', 'user', (string)$userId);

        $_SESSION['flash'] = ['type' => 'success', 'message' => '2FA enabled successfully!'];
        return $response->withHeader('Location', '/config')->withStatus(302);
    }

    public function disableTwoFactor(Request $request, Response $response): Response
    {
        $userId = $_SESSION['user']['id'];
        $this->authService->enableTwoFactor($userId, false);
        $this->authService->updateTwoFactorSecret($userId, null);

        $this->auditLog->log('disable_2fa', 'user', (string)$userId);

        $_SESSION['flash'] = ['type' => 'success', 'message' => '2FA disabled successfully!'];
        return $response->withHeader('Location', '/config')->withStatus(302);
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

        $this->auditLog->log('update_config', null, null, null, $data);

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Settings saved successfully!'];
        
        return $response->withHeader('Location', '/config')->withStatus(302);
    }
}
