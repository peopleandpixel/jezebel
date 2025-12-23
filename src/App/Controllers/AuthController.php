<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Auth\AuthService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController
{
    public function __construct(
        private AuthService $authService,
        private TemplateRenderer $renderer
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

            return $response->withHeader('Location', '/dashboard')->withStatus(302);
        }

        $_SESSION['login_attempt_username'] = $username;
        return $response->withHeader('Location', '/login')->withStatus(302);
    }

    public function logout(Request $request, Response $response): Response
    {
        if (isset($_SESSION['user'])) {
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
