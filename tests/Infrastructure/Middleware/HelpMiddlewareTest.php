<?php

namespace Jezebel\Tests\Infrastructure\Middleware;

use Jezebel\Infrastructure\Middleware\HelpMiddleware;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;
use Slim\Routing\Route;
use Slim\Routing\RouteContext;

class HelpMiddlewareTest extends TestCase
{
    public function testProcessDoesNotThrowErrorWhenRoutingNotCompleted(): void
    {
        $middleware = new HelpMiddleware();
        $request = $this->createMock(ServerRequestInterface::class);
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->method('handle')->willReturn(new Response());

        $response = $middleware->process($request, $handler);
        $this->assertInstanceOf(ResponseInterface::class, $response);
    }
}
