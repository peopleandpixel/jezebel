<?php

namespace Jezebel\Infrastructure\Middleware;

use Jezebel\Core\Auth\AuthService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        protected AuthService $authService,
        protected ?string $requiredRole = null
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
            $rememberToken = $request->getCookieParams()['remember_me'] ?? null;
            if ($rememberToken) {
                $user = $this->authService->verifyRememberToken($rememberToken);
                if ($user) {
                    $_SESSION['user'] = [
                        'id' => $user->id,
                        'username' => $user->username,
                        'role' => $user->role,
                        'extension' => $user->extension,
                        'tenant_id' => $user->tenantId
                    ];
                }
            }
        }

        if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
            $response = new Response();
            return $response->withHeader('Location', '/login')->withStatus(302);
        }

        if ($this->requiredRole && $_SESSION['user']['role'] !== $this->requiredRole) {
            $response = new Response();
            $response->getBody()->write('Forbidden - You do not have the required role.');
            return $response->withStatus(403);
        }

        return $handler->handle($request);
    }
}
