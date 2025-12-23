<?php

namespace Jezebel\Tests\App\Controllers;

use Jezebel\App\Controllers\CDRController;
use Jezebel\Core\CDR\CDRImporter;
use Jezebel\Core\CDR\CDRService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

class CDRControllerTest extends TestCase
{
    private $cdrService;
    private $cdrImporter;
    private $renderer;
    private $controller;

    protected function setUp(): void
    {
        $this->cdrService = $this->createMock(CDRService::class);
        $this->cdrImporter = $this->createMock(CDRImporter::class);
        $engine = $this->createMock(\Latte\Engine::class);
        $this->renderer = new TemplateRenderer($engine);
        
        $this->controller = new CDRController(
            $this->cdrService,
            $this->cdrImporter,
            $this->renderer
        );

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user'] = ['id' => 1, 'username' => 'admin'];
    }

    public function testIndexTriggersImport(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getQueryParams')->willReturn(['page' => 1]);
        $response = new Response();

        // Expect import to be called
        $this->cdrImporter->expects($this->once())
            ->method('import')
            ->willReturn(5);

        $this->cdrService->method('getAll')->willReturn([]);
        $this->cdrService->method('count')->willReturn(0);

        $this->controller->index($request, $response);
        $this->assertTrue(true); // Explicit assertion
    }
}
