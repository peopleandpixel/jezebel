<?php

namespace Jezebel\Infrastructure\Middleware;

use Jezebel\Infrastructure\Cache\CacheInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

class RateLimitMiddleware implements MiddlewareInterface
{
    public function __construct(
        private CacheInterface $cache,
        private int $limit = 60,
        private int $window = 60,
        private string $prefix = 'ratelimit:'
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $ip = $this->getClientIp($request);
        $key = $this->prefix . md5($ip . $request->getUri()->getPath());

        $current = $this->cache->get($key) ?: 0;

        if ($current >= $this->limit) {
            $response = new Response();
            $response->getBody()->write(json_encode([
                'status' => 'error',
                'message' => 'Rate limit exceeded. Please try again later.'
            ]));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withHeader('X-RateLimit-Limit', (string)$this->limit)
                ->withHeader('X-RateLimit-Remaining', '0')
                ->withStatus(429);
        }

        $this->cache->set($key, $current + 1, $this->window);

        $response = $handler->handle($request);

        return $response
            ->withHeader('X-RateLimit-Limit', (string)$this->limit)
            ->withHeader('X-RateLimit-Remaining', (string)($this->limit - ($current + 1)));
    }

    private function getClientIp(ServerRequestInterface $request): string
    {
        $serverParams = $request->getServerParams();
        
        if (!empty($serverParams['HTTP_CLIENT_IP'])) {
            return $serverParams['HTTP_CLIENT_IP'];
        }
        
        if (!empty($serverParams['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $serverParams['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }
        
        return $serverParams['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    public function withLimit(int $limit, int $window = 60): self
    {
        $clone = clone $this;
        $clone->limit = $limit;
        $clone->window = $window;
        return $clone;
    }
}
