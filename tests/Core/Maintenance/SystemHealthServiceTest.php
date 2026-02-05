<?php

namespace Jezebel\Tests\Core\Maintenance;

use Jezebel\Core\Maintenance\SystemHealthService;
use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Core\Asterisk\AsteriskARI;
use Jezebel\Core\Maintenance\MonitoringService;
use PHPUnit\Framework\TestCase;
use PDO;

class SystemHealthServiceTest extends TestCase
{
    public function testGetHealthReport(): void
    {
        $ami = $this->createMock(AsteriskManager::class);
        $ari = $this->createMock(AsteriskARI::class);
        $pdo = $this->createMock(PDO::class);
        $monitoring = $this->createMock(MonitoringService::class);

        $ami->expects($this->once())->method('connect')->willReturn(true);
        $ari->expects($this->once())->method('getApplications')->willReturn([]);
        
        $monitoring->expects($this->exactly(2))->method('getSystemStats')->willReturn([
            'cpu_load' => [0.1, 0.2, 0.3],
            'memory' => ['total' => 1000, 'used' => 500, 'free' => 500],
            'disk' => ['total' => 1000, 'used' => 200, 'free' => 800]
        ]);

        $service = new SystemHealthService($ami, $ari, $pdo, $monitoring);
        $report = $service->getHealthReport();

        $this->assertArrayHasKey('timestamp', $report);
        $this->assertEquals('OK', $report['database']['status']);
        $this->assertEquals('OK', $report['asterisk_ami']['status']);
        $this->assertEquals('OK', $report['asterisk_ari']['status']);
        $this->assertFalse($report['disk_low']);
    }
}
