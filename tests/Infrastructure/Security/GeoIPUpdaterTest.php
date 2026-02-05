<?php

namespace Jezebel\Tests\Infrastructure\Security;

use Jezebel\Infrastructure\Security\GeoIPUpdaterService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class GeoIPUpdaterTest extends TestCase
{
    public function testUpdateFailsWithoutLicenseKey(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('MaxMind License Key is not configured'));

        $config = [
            'database_path' => '/tmp/geo.mmdb',
            'license_key' => '',
            'update_url' => 'http://example.com/',
        ];

        $service = new GeoIPUpdaterService($config, $logger);
        $result = $service->update();

        $this->assertFalse($result);
    }
}
