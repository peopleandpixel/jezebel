<?php

namespace Jezebel\Tests\App\Controllers;

use Jezebel\App\Controllers\EpmController;
use Jezebel\Core\EPM\ProvisioningEngine;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use PDO;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

class EpmControllerTest extends TestCase
{
    private $db;
    private $renderer;
    private $provisioningEngine;
    private $controller;

    protected function setUp(): void
    {
        $this->db = $this->createMock(PDO::class);
        $engine = $this->createMock(\Latte\Engine::class);
        $this->renderer = new TemplateRenderer($engine);
        $this->provisioningEngine = $this->createMock(ProvisioningEngine::class);
        $this->controller = new EpmController($this->db, $this->renderer, $this->provisioningEngine);
    }

    public function testProvisionSuccess(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();
        $args = ['mac' => '001122334455'];

        $this->provisioningEngine->method('provision')->with('001122334455')->willReturn('config content');

        $res = $this->controller->provision($request, $response, $args);
        
        $this->assertEquals(200, $res->getStatusCode());
        $this->assertEquals('config content', (string)$res->getBody());
    }

    public function testProvisionNotFound(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();
        $args = ['mac' => 'unknown'];

        $this->provisioningEngine->method('provision')->willReturn(null);

        $res = $this->controller->provision($request, $response, $args);
        
        $this->assertEquals(404, $res->getStatusCode());
    }
}
