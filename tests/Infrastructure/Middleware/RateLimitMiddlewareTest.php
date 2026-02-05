<?php

namespace Jezebel\Tests\Infrastructure\Middleware;

use Jezebel\Infrastructure\Cache\CacheInterface;
use Jezebel\Infrastructure\Middleware\RateLimitMiddleware;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

class RateLimitMiddlewareTest extends TestCase
{
    private $cache;
    private $middleware;
    private $request;
    private $handler;

    protected function setUp(): void
    {
        $this->cache = $this->createMock(CacheInterface::class);
        $this->middleware = new RateLimitMiddleware($this->cache, 2, 60);
        
        $uri = $this->createMock(UriInterface::class);
        $uri->method('getPath')->willReturn('/api/test');
        
        $this->request = $this->createMock(ServerRequestInterface::class);
        $this->request->method('getUri')->willReturn($uri);
        $this->request->method('getServerParams')->willReturn(['REMOTE_ADDR' => '127.0.0.1']);
        
        $this->handler = $this->createMock(RequestHandlerInterface::class);
    }

    public function testAllowsRequestWithinLimit(): void
    {
        $this->cache->method('get')->willReturn(0);
        $this->cache->expects($this->once())->method('set');
        
        $this->handler->method('handle')->willReturn(new Response());
        
        $response = $this->middleware->process($this->request, $this->handler);
        
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('2', $response->getHeaderLine('X-RateLimit-Limit'));
        $this->assertEquals('1', $response->getHeaderLine('X-RateLimit-Remaining'));
    }

    public function testBlocksRequestExceedingLimit(): void
    {
        $this->cache->method('get')->willReturn(2);
        
        $this->handler->expects($this->never())->method('handle');
        
        $response = $this->middleware->process($this->request, $this->handler);
        
        $this->assertEquals(429, $response->getStatusCode());
        $this->assertEquals('2', $response->getHeaderLine('X-RateLimit-Limit'));
        $this->assertEquals('0', $response->getHeaderLine('X-RateLimit-Remaining'));
        
        $body = json_decode((string)$response->getBody(), true);
        $this->assertEquals('error', $body['status']);
    }

    public function testDifferentLimitsViaWithLimit(): void
    {
        $newMiddleware = $this->middleware->withLimit(5, 120);
        $this->cache->method('get')->willReturn(0);
        $this->handler->method('handle')->willReturn(new Response());

        $response = $newMiddleware->process($this->request, $this->handler);
        
        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('5', $response->getHeaderLine('X-RateLimit-Limit'));
        $this->assertEquals('4', $response->getHeaderLine('X-RateLimit-Remaining'));
    }
}
