<?php

namespace Jezebel\Tests\App\Controllers\Api;

use Jezebel\App\Controllers\Api\MonitoringApiController;
use Jezebel\Core\Asterisk\AsteriskManager;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Psr7\Response;

class MonitoringApiControllerTest extends TestCase
{
    private $ami;
    private $controller;

    protected function setUp(): void
    {
        $this->ami = $this->createMock(AsteriskManager::class);
        $this->controller = new MonitoringApiController($this->ami);
    }

    public function testChannelsReturnsJson(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $response = new Response();

        $this->ami->method('connect')->willReturn(true);

        $res = $this->controller->channels($request, $response);
        
        $this->assertEquals(200, $res->getStatusCode());
        $this->assertEquals('application/json', $res->getHeaderLine('Content-Type'));
        
        $body = (string)$res->getBody();
        $data = json_decode($body, true);
        
        $this->assertIsArray($data);
        $this->assertNotEmpty($data);
        $this->assertEquals('PJSIP/6001-00000001', $data[0]['channel']);
    }

    public function testHangupSuccess(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getQueryParams')->willReturn(['channel' => 'PJSIP/6001-00000001']);
        $response = new Response();

        $this->ami->expects($this->once())
            ->method('hangup')
            ->with('PJSIP/6001-00000001');

        $res = $this->controller->hangup($request, $response);
        
        $this->assertEquals(200, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $this->assertEquals('success', $body['status']);
    }

    public function testHangupMissingChannel(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getQueryParams')->willReturn([]);
        $response = new Response();

        $res = $this->controller->hangup($request, $response);
        
        $this->assertEquals(400, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $this->assertEquals('error', $body['status']);
    }

    public function testTransferSuccess(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getQueryParams')->willReturn([
            'channel' => 'PJSIP/6001-00000001',
            'exten' => '100'
        ]);
        $response = new Response();

        $this->ami->expects($this->once())
            ->method('transfer')
            ->with('PJSIP/6001-00000001', '100');

        $res = $this->controller->transfer($request, $response);
        
        $this->assertEquals(200, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $this->assertEquals('success', $body['status']);
    }

    public function testSpySuccess(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $request->method('getQueryParams')->willReturn([
            'channel' => 'PJSIP/6001-00000001',
            'extension' => '6002'
        ]);
        $response = new Response();

        $this->ami->expects($this->once())
            ->method('spy')
            ->with('6002', 'PJSIP/6001-00000001');

        $res = $this->controller->spy($request, $response);
        
        $this->assertEquals(200, $res->getStatusCode());
        $body = json_decode((string)$res->getBody(), true);
        $this->assertEquals('success', $body['status']);
    }
}
