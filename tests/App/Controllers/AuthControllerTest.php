<?php

namespace Jezebel\Tests\App\Controllers;

use Jezebel\App\Controllers\AuthController;
use Jezebel\Core\Auth\AuthService;
use Jezebel\Core\Auth\User;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Infrastructure\Security\TwoFactorService;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

class AuthControllerTest extends TestCase
{
    private $authService;
    private $renderer;
    private $twoFactorService;
    private $controller;

    protected function setUp(): void
    {
        $this->authService = $this->createMock(AuthService::class);
        $this->renderer = $this->createMock(TemplateRenderer::class);
        $this->twoFactorService = $this->createMock(TwoFactorService::class);
        $this->controller = new AuthController(
            $this->authService, 
            $this->renderer,
            $this->twoFactorService
        );
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
    }

    public function testShowLogin(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();

        $this->renderer->expects($this->once())
            ->method('template')
            ->willReturn(new Response());

        $result = $this->controller->showLogin($request, $response);
        $this->assertInstanceOf(ResponseInterface::class, $result);
    }

    public function testLoginSuccessNo2fa(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturn([
            'username' => 'admin',
            'password' => 'password'
        ]);

        $user = new User(1, 'admin', 'admin', null, null, null, null, false);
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

    public function testLoginRedirectsTo2faIfEnabled(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturn([
            'username' => 'admin',
            'password' => 'password'
        ]);

        $user = new User(1, 'admin', 'admin', null, null, null, 'SECRET', true);
        $this->authService->method('authenticate')->willReturn($user);

        $response = new Response();
        $result = $this->controller->login($request, $response);

        $this->assertEquals(302, $result->getStatusCode());
        $this->assertEquals(['/login/2fa'], $result->getHeader('Location'));
        $this->assertEquals(1, $_SESSION['2fa_pending_user_id']);
    }

    public function testVerifyTwoFactorSuccess(): void
    {
        $_SESSION['2fa_pending_user_id'] = 1;
        $user = new User(1, 'admin', 'admin', null, null, null, 'SECRET', true);
        
        $this->authService->method('findById')->with(1)->willReturn($user);
        $this->twoFactorService->method('verifyCode')->with('SECRET', '123456')->willReturn(true);

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturn(['code' => '123456']);
        $response = new Response();

        $res = $this->controller->verifyTwoFactor($request, $response);

        $this->assertEquals(302, $res->getStatusCode());
        $this->assertEquals(['/dashboard'], $res->getHeader('Location'));
        $this->assertArrayHasKey('user', $_SESSION);
        $this->assertArrayNotHasKey('2fa_pending_user_id', $_SESSION);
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
