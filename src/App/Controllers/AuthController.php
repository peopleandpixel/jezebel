<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Auth\AuthService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Infrastructure\Security\AuditLogService;
use Jezebel\Infrastructure\Security\TwoFactorService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly TemplateRenderer $renderer,
        private readonly TwoFactorService $twoFactorService,
        private readonly AuditLogService $auditLog
    ) {
    }

    public function showLogin(Request $request, Response $response): Response
    {
        return $this->renderer->template($response, 'login.latte', [
            'username' => $_SESSION['login_attempt_username'] ?? ''
        ]);
    }

    public function login(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody() ?? [];
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';
        $remember = isset($data['remember']);

        $user = $this->authService->authenticate($username, $password);

        if ($user) {
            if ($user->twoFactorEnabled) {
                $_SESSION['2fa_pending_user_id'] = $user->id;
                $_SESSION['2fa_pending_remember'] = $remember;
                return $response->withHeader('Location', '/login/2fa')->withStatus(302);
            }

            $this->completeLogin($user, $remember);
            $this->auditLog->log('login_success', 'user', (string)$user->id);
            return $response->withHeader('Location', '/dashboard')->withStatus(302);
        }

        $this->auditLog->log('login_failure', 'user', null, null, ['username' => $username]);
        $_SESSION['login_attempt_username'] = $username;
        return $response->withHeader('Location', '/login')->withStatus(302);
    }

    public function showTwoFactor(Request $request, Response $response): Response
    {
        if (!isset($_SESSION['2fa_pending_user_id'])) {
            return $response->withHeader('Location', '/login')->withStatus(302);
        }

        return $this->renderer->template($response, 'login_2fa.latte', []);
    }

    public function verifyTwoFactor(Request $request, Response $response): Response
    {
        if (!isset($_SESSION['2fa_pending_user_id'])) {
            return $response->withHeader('Location', '/login')->withStatus(302);
        }

        $data = $request->getParsedBody() ?? [];
        $code = $data['code'] ?? '';
        $userId = $_SESSION['2fa_pending_user_id'];
        $remember = $_SESSION['2fa_pending_remember'] ?? false;

        $user = $this->authService->findById($userId);
        if ($user && $user->twoFactorSecret && $this->twoFactorService->verifyCode($user->twoFactorSecret, $code)) {
            unset($_SESSION['2fa_pending_user_id']);
            unset($_SESSION['2fa_pending_remember']);
            
            $this->completeLogin($user, $remember);
            $this->auditLog->log('login_success_2fa', 'user', (string)$user->id);
            return $response->withHeader('Location', '/dashboard')->withStatus(302);
        }

        $this->auditLog->log('login_failure_2fa', 'user', (string)$userId);
        return $this->renderer->template($response, 'login_2fa.latte', [
            'error' => 'Invalid authentication code.'
        ]);
    }

    private function completeLogin($user, bool $remember): void
    {
        $_SESSION['user'] = [
            'id' => $user->id,
            'username' => $user->username,
            'role' => $user->role,
            'extension' => $user->extension,
            'tenant_id' => $user->tenantId
        ];
        unset($_SESSION['login_attempt_username']);

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $this->authService->updateRememberToken($user->id, $token);
            setcookie('remember_me', $token, [
                'expires' => time() + (86400 * 30), // 30 days
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }
    }

    public function logout(Request $request, Response $response): Response
    {
        if (isset($_SESSION['user'])) {
            $this->auditLog->log('logout', 'user', (string)$_SESSION['user']['id']);
            $this->authService->updateRememberToken($_SESSION['user']['id'], null);
        }
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
        setcookie('remember_me', '', time() - 3600, '/');
        return $response->withHeader('Location', '/login')->withStatus(302);
    }
}
