<?php

namespace Jezebel\Infrastructure\Middleware;

use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Routing\RouteContext;

class HelpMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        try {
            $routeContext = RouteContext::fromRequest($request);
            $route = $routeContext->getRoute();
        } catch (\RuntimeException) {
            return $handler->handle($request);
        }

        if ($route) {
            $routeName = $route->getName();
            if (!$routeName) {
                // Fallback to pattern if name is not set
                $routeName = trim($route->getPattern(), '/');
                $routeName = str_replace(['/', '{', '}', '[', ']'], ['.', '', '', '', ''], $routeName);
            }
            
            if ($routeName) {
                TemplateRenderer::addGlobalData('current_route', $routeName);
            }
        }

        return $handler->handle($request);
    }
}
