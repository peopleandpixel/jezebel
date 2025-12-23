<?php

namespace Jezebel\Infrastructure\Renderer;

use Latte\Engine;
use Psr\Http\Message\ResponseInterface;

final class TemplateRenderer
{
    private static array $globalData = [];

    public function __construct(
        private readonly Engine $engine,
    ) {
    }

    public static function addGlobalData(string $key, mixed $value): void
    {
        self::$globalData[$key] = $value;
    }

    public function template(
        ResponseInterface $response,
        string $template,
        array $data = [],
    ): ResponseInterface
    {
        $data = array_merge(self::$globalData, $data);

        // Automatically inject flash messages if they exist in session
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['flash'])) {
            $data['flash'] = $data['flash'] ?? $_SESSION['flash'];
            unset($_SESSION['flash']);
        }

        $string = $this->engine->renderToString($template, $data);
        $response->getBody()->write($string);

        return $response;
    }
}