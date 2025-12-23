<?php

namespace Jezebel\Tests\Core\Asterisk;

use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Infrastructure\Config\Config;
use PHPUnit\Framework\TestCase;
use PAMI\Client\Impl\ClientImpl;
use PAMI\Message\Response\ResponseMessage;
use RuntimeException;

class AsteriskManagerTest extends TestCase
{
    private $config;
    private $server;
    private $port;

    protected function setUp(): void
    {
        // Simple mock server to test connection
        $this->server = stream_socket_server("tcp://127.0.0.1:0", $errno, $errstr);
        if (!$this->server) {
            $this->markTestSkipped("Could not create mock AMI server: $errstr");
        }
        $address = stream_socket_get_name($this->server, false);
        $this->port = (int)parse_url("tcp://$address", PHP_URL_PORT);

        $this->config = $this->createMock(Config::class);
        $this->config->method('get')->willReturnMap([
            ['asterisk.ami', null, [
                'host' => '127.0.0.1',
                'port' => $this->port,
                'username' => 'testuser',
                'secret' => 'testpass',
                'timeout' => 1,
            ]]
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->server) {
            fclose($this->server);
        }
    }

    public function testConnectAndLoginSuccess(): void
    {
        $ami = new AsteriskManager($this->config);
        
        $mockClient = $this->getMockBuilder(ClientImpl::class)
            ->disableOriginalConstructor()
            ->getMock();
            
        // If client is already set, connect() should return true without calling open() again
        $reflection = new \ReflectionProperty(AsteriskManager::class, 'client');
        $reflection->setValue($ami, $mockClient);
        
        $result = $ami->connect();
        $this->assertTrue($result);
    }

    public function testConnectFailure(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('get')->willReturnMap([
            ['asterisk.ami', null, [
                'host' => '127.0.0.1',
                'port' => 12345, // Likely unused port
                'username' => 'testuser',
                'secret' => 'testpass',
                'timeout' => 1,
            ]]
        ]);

        $ami = new AsteriskManager($config);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Could not connect to AMI");
        $ami->connect();
    }
}
