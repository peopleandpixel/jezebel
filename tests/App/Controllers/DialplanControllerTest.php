<?php

namespace Jezebel\Tests\App\Controllers;

use Jezebel\App\Controllers\DialplanController;
use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

class DialplanControllerTest extends TestCase
{
    private $configService;
    private $renderer;
    private $asteriskConfig;
    private $asteriskManager;
    private $controller;
    private $mockDir;

    protected function setUp(): void
    {
        $this->mockDir = realpath(__DIR__ . '/../../../tmp') . '/tests/asterisk_mock_dialplan/';
        if (!is_dir($this->mockDir)) {
            mkdir($this->mockDir, 0777, true);
        }

        $this->configService = $this->createMock(ConfigService::class);
        $this->configService->method('getSettings')->willReturn([
            'asterisk' => [
                'config_path' => $this->mockDir
            ]
        ]);

        $engine = $this->createMock(\Latte\Engine::class);
        $this->renderer = new TemplateRenderer($engine);
        
        $this->asteriskConfig = new AsteriskConfig(null);
        AsteriskConfig::clearStaticCache();

        $this->asteriskManager = $this->createMock(AsteriskManager::class);

        $this->controller = new DialplanController(
            $this->renderer,
            $this->configService,
            $this->asteriskConfig,
            $this->asteriskManager
        );

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    protected function tearDown(): void
    {
        if (file_exists($this->mockDir . 'extensions.conf')) {
            unlink($this->mockDir . 'extensions.conf');
        }
        if (is_dir($this->mockDir)) {
            rmdir($this->mockDir);
        }
    }

    public function testStoreAddsEntryToExtensionsConf(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturn([
            'context' => 'from-internal',
            'extension' => '100',
            'priority' => '1',
            'application' => 'Dial',
            'arguments' => 'PJSIP/100,20'
        ]);
        $response = new Response();

        $result = $this->controller->store($request, $response);
        
        $this->assertEquals(302, $result->getStatusCode());
        
        $configContent = file_get_contents($this->mockDir . 'extensions.conf');
        $this->assertStringContainsString('[from-internal]', $configContent);
        $this->assertStringContainsString('exten => 100,1,Dial(PJSIP/100,20)', $configContent);
    }

    public function testDeleteRemovesEntryFromExtensionsConf(): void
    {
        file_put_contents($this->mockDir . 'extensions.conf', "[from-internal]\nexten => 100,1,Dial(PJSIP/100,20)\n");

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturn([
            'context' => 'from-internal',
            'entry' => '100,1,Dial(PJSIP/100,20)'
        ]);
        $response = new Response();

        $result = $this->controller->delete($request, $response);
        
        $this->assertEquals(302, $result->getStatusCode());
        
        $configContent = file_get_contents($this->mockDir . 'extensions.conf');
        $this->assertStringNotContainsString('exten => 100,1,Dial(PJSIP/100,20)', $configContent);
    }
}
