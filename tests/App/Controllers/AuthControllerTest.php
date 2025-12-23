<?php

namespace Jezebel\Tests\App\Controllers;

use Jezebel\App\Controllers\AuthController;
use Jezebel\Core\Auth\AuthService;
use Jezebel\Core\Auth\User;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

class AuthControllerTest extends TestCase
{
    private $authService;
    private $renderer;
    private $controller;

    protected function setUp(): void
    {
        $this->authService = $this->createMock(AuthService::class);
        $engine = $this->createMock(\Latte\Engine::class);
        $this->renderer = new TemplateRenderer($engine);
        $this->controller = new AuthController($this->authService, $this->renderer);
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function testShowLogin(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();

        $result = $this->controller->showLogin($request, $response);
        $this->assertInstanceOf(ResponseInterface::class, $result);
    }

    public function testLoginSuccess(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturn([
            'username' => 'admin',
            'password' => 'password'
        ]);

        $user = new User(1, 'admin', 'admin');
        $this->authService->expects($this->once())
            ->method('authenticate')
            ->with('admin', 'password')
            ->willReturn($user);

        $response = new Response();
        $result = $this->controller->login($request, $response);

        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals(['/dashboard'], $result->getHeader('Location'));
        $this->assertEquals(1, $_SESSION['user']['id']);
    }

    public function testLoginFailure(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturn([
            'username' => 'wrong',
            'password' => 'wrong'
        ]);

        $this->authService->expects($this->once())
            ->method('authenticate')
            ->willReturn(null);

        $response = new Response();
        $result = $this->controller->login($request, $response);

        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals(['/login'], $result->getHeader('Location'));
        $this->assertEquals('wrong', $_SESSION['login_attempt_username']);
    }

    public function testLogout(): void
    {
        $_SESSION['user'] = ['id' => 1];
        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();

        $this->authService->expects($this->once())
            ->method('updateRememberToken')
            ->with(1, null);

        $result = $this->controller->logout($request, $response);

        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals(['/login'], $result->getHeader('Location'));
        $this->assertArrayNotHasKey('user', $_SESSION);
    }
}
