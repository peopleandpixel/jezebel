<?php

namespace Jezebel\Tests\App\Controllers\Api;

use Jezebel\App\Controllers\Api\DashboardApiController;
use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Core\Maintenance\Fail2BanService;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Security\GeoIPService;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

class DashboardApiControllerTest extends TestCase
{
    private $ami;
    private $configService;
    private $asteriskConfig;
    private $fail2BanService;
    private $geoIPService;
    private $controller;

    protected function setUp(): void
    {
        $this->ami = $this->createMock(AsteriskManager::class);
        $this->configService = $this->createMock(ConfigService::class);
        $this->asteriskConfig = $this->createMock(AsteriskConfig::class);
        $this->fail2BanService = $this->createMock(Fail2BanService::class);
        $this->geoIPService = $this->createMock(GeoIPService::class);

        $this->configService->method('getSettings')->willReturn([
            'asterisk' => ['config_path' => '/tmp/asterisk/']
        ]);

        $this->controller = new DashboardApiController(
            $this->ami,
            $this->configService,
            $this->asteriskConfig,
            $this->fail2BanService,
            $this->geoIPService
        );
    }

    public function testStatsReturnsJson(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();

        $this->ami->method('connect')->willReturn(false);

        $res = $this->controller->stats($request, $response);
        
        $this->assertEquals(200, $res->getStatusCode());
        $this->assertEquals('application/json', $res->getHeaderLine('Content-Type'));
        
        $body = json_decode((string)$res->getBody(), true);
        $this->assertArrayHasKey('ami_status', $body);
        $this->assertArrayHasKey('extensions', $body);
        $this->assertArrayHasKey('trunks', $body);
        $this->assertArrayHasKey('active_calls', $body);
    }

    public function testSystemReturnsJson(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();

        $res = $this->controller->system($request, $response);
        
        $this->assertEquals(200, $res->getStatusCode());
        $this->assertEquals('application/json', $res->getHeaderLine('Content-Type'));
        
        $body = json_decode((string)$res->getBody(), true);
        $this->assertArrayHasKey('cpu', $body);
        $this->assertArrayHasKey('ram', $body);
        $this->assertArrayHasKey('disk', $body);
        $this->assertArrayHasKey('uptime', $body);
    }

    public function testBlockedIpsReturnsJson(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();

        $this->fail2BanService->method('getStatus')->willReturn([]);

        $res = $this->controller->blockedIps($request, $response);
        
        $this->assertEquals(200, $res->getStatusCode());
        $this->assertEquals('application/json', $res->getHeaderLine('Content-Type'));
        
        $body = json_decode((string)$res->getBody(), true);
        $this->assertIsArray($body);
    }
}
