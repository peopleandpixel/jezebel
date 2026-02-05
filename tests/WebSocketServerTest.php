<?php
namespace Jezebel\Tests;

use PHPUnit\Framework\TestCase;

class WebSocketServerTest extends TestCase {
    public function testWebSocketFileExists(): void {
        $this->assertFileExists(__DIR__ . '/../bin/websocket.php');
    }

    public function testBroadcasterClassExists(): void {
        $this->assertTrue(class_exists('Jezebel\Infrastructure\WebSocket\AmiEventBroadcaster'));
    }
}
