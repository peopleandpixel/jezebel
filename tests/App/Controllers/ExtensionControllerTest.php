<?php

namespace Jezebel\Tests\App\Controllers;

use Jezebel\App\Controllers\ExtensionController;
use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;
use PDO;

class ExtensionControllerTest extends TestCase
{
    private $configService;
    private $renderer;
    private $asteriskConfig;
    private $pdo;
    private $controller;
    private $mockDir;

    protected function setUp(): void
    {
        $this->mockDir = realpath(__DIR__ . '/../../../tmp') . '/tests/asterisk_mock/';
        if (!is_dir($this->mockDir)) {
            mkdir($this->mockDir, 0777, true);
        }

        $this->configService = $this->createMock(ConfigService::class);
        $this->configService->method('getSettings')->willReturn([
            'asterisk' => [
                'config_path' => $this->mockDir
            ],
            'app' => [
                'env' => 'testing'
            ]
        ]);

        $engine = $this->createMock(\Latte\Engine::class);
        $this->renderer = new TemplateRenderer($engine);
        
        $this->asteriskConfig = new AsteriskConfig(null);
        AsteriskConfig::clearStaticCache();
        
        // Mock PDO
        $this->pdo = $this->createMock(PDO::class);

        $this->controller = new ExtensionController(
            $this->configService,
            $this->renderer,
            $this->asteriskConfig,
            $this->pdo
        );

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user'] = ['id' => 1, 'username' => 'admin'];
    }

    protected function tearDown(): void
    {
        if (file_exists($this->mockDir . 'pjsip.conf')) {
            unlink($this->mockDir . 'pjsip.conf');
        }
        if (is_dir($this->mockDir)) {
            rmdir($this->mockDir);
        }
    }

    public function testIndexLoadsExtensionsFromConfig(): void
    {
        $pjsipContent = <<<EOT
[6001]
type=endpoint
auth=6001
aors=6001
context=from-internal

[6001]
type=auth
auth_type=userpass
password=6001
username=6001

[6001]
type=aor
max_contacts=1
EOT;
        file_put_contents($this->mockDir . 'pjsip.conf', $pjsipContent);

        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();

        // We expect PDO to be queried for sync
        $stmt = $this->createMock(\PDOStatement::class);
        $this->pdo->method('prepare')->willReturn($stmt);

        $result = $this->controller->index($request, $response);
        
        $this->assertEquals(200, $result->getStatusCode());
    }

    public function testIndexDetectsExtensionsCorrectly(): void
    {
        $pjsipContent = <<<EOT
[6001]
type=endpoint
context=from-internal

[6001]
type=auth
password=secret6001

[my-template](!)
type=endpoint
context=default

[6002](my-template)
type=endpoint
EOT;
        file_put_contents($this->mockDir . 'pjsip.conf', $pjsipContent);

        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();

        $stmt = $this->createMock(\PDOStatement::class);
        $this->pdo->method('prepare')->willReturn($stmt);

        // Capture extensions passed to renderer
        $capturedExtensions = [];
        $engine = $this->createMock(\Latte\Engine::class);
        $engine->method('renderToString')->willReturnCallback(function($file, $params) use (&$capturedExtensions) {
            $capturedExtensions = $params['extensions'];
            return '';
        });
        
        // Need to recreate controller or inject new renderer
        $renderer = new TemplateRenderer($engine);
        $controller = new ExtensionController(
            $this->configService,
            $renderer,
            $this->asteriskConfig,
            $this->pdo
        );

        $controller->index($request, $response);
        
        $this->assertArrayHasKey('6001', $capturedExtensions);
        $this->assertEquals('secret6001', $capturedExtensions['6001']['password']);
        
        // 6002 should also be detected because it uses a template even if not numeric (but it is numeric here)
        $this->assertArrayHasKey('6002', $capturedExtensions);
    }

    public function testStoreAddsToConfigAndDb(): void
    {
        // Pre-create the file to avoid issues if it doesn't exist
        file_put_contents($this->mockDir . 'pjsip.conf', "; Initial content\n");

        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getParsedBody')->willReturn([
            'number' => '6003',
            'password' => 'pass6003',
            'name' => 'Test 6003',
            'context' => 'from-internal'
        ]);
        $response = new Response();

        $stmt = $this->createMock(\PDOStatement::class);
        $this->pdo->expects($this->once())->method('prepare')->willReturn($stmt);
        $stmt->expects($this->once())->method('execute');

        $result = $this->controller->store($request, $response);
        
        $this->assertEquals(302, $result->getStatusCode());
        
        $configContent = file_get_contents($this->mockDir . 'pjsip.conf');
        $this->assertStringContainsString('[6003]', $configContent);
        $this->assertStringContainsString('password = pass6003', $configContent);
    }

    public function testDeleteRemovesFromConfigAndDb(): void
    {
        // Setup initial config
        $pjsipContent = "[6001]\ntype=endpoint\n\n[6001]\ntype=auth\npassword=6001\n";
        file_put_contents($this->mockDir . 'pjsip.conf', $pjsipContent);

        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();

        $stmt = $this->createMock(\PDOStatement::class);
        $this->pdo->expects($this->once())->method('prepare')->willReturn($stmt);
        $stmt->expects($this->once())->method('execute');

        $result = $this->controller->delete($request, $response, ['number' => '6001']);
        
        $this->assertEquals(302, $result->getStatusCode());
        
        $configContent = file_get_contents($this->mockDir . 'pjsip.conf');
        $this->assertStringNotContainsString('[6001]', $configContent);
    }
}
