<?php

namespace Jezebel\Tests\Infrastructure;

use Jezebel\Core\Auth\AuthService;
use Jezebel\Infrastructure\Middleware\AuthMiddleware;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

class AuthMiddlewareTest extends TestCase
{
    private $authService;
    private $request;
    private $handler;

    protected function setUp(): void
    {
        $this->authService = $this->createMock(AuthService::class);
        $this->request = $this->createMock(ServerRequestInterface::class);
        $this->handler = $this->createMock(RequestHandlerInterface::class);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
    }

    public function testProcessWithUserSessionAsStringRedirectsToLogin(): void
    {
        @$_SESSION['user'] = 'some_string_instead_of_array';
        
        $middleware = new AuthMiddleware($this->authService, 'admin');
        
        $response = $middleware->process($this->request, $this->handler);
        
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('/login', $response->getHeaderLine('Location'));
    }

    public function testProcessWithValidUserSession(): void
    {
        $_SESSION['user'] = [
            'id' => 1,
            'username' => 'admin',
            'role' => 'admin'
        ];
        
        $this->handler->method('handle')->willReturn(new Response());
        
        $middleware = new AuthMiddleware($this->authService, 'admin');
        $response = $middleware->process($this->request, $this->handler);
        
        $this->assertInstanceOf(ResponseInterface::class, $response);
        $this->assertEquals(200, $response->getStatusCode());
    }
}
