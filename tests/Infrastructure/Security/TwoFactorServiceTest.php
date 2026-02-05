<?php

namespace Jezebel\Tests\Infrastructure\Security;

use Jezebel\Infrastructure\Security\TwoFactorService;
use PHPUnit\Framework\TestCase;

class TwoFactorServiceTest extends TestCase
{
    private TwoFactorService $service;

    protected function setUp(): void
    {
        $this->service = new TwoFactorService();
    }

    public function testGenerateSecret(): void
    {
        $secret = $this->service->generateSecret();
        $this->assertEquals(16, strlen($secret));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', $secret);
    }

    public function testVerifyCode(): void
    {
        $secret = 'JBSWY3DPEHPK3PXP'; // Base32 for 'Hello!'
        
        // We can't easily test with real time unless we mock time, 
        // but we can test the internal calculateCode if we make it public or use reflection.
        // For now, let's use reflection to test calculateCode directly.
        
        $reflection = new \ReflectionClass(TwoFactorService::class);
        $method = $reflection->getMethod('calculateCode');
        $method->setAccessible(true);
        
        // Time slice for 2023-01-01 00:00:00 UTC (1672531200)
        $timeSlice = 1672531200 / 30;
        
        $code = $method->invoke($this->service, $secret, $timeSlice);
        // Let's debug and see what we get for 'Hello!' (JBSWY3DPEHPK3PXP) at T=1672531200
        // RFC 4226/6238 examples usually use specific seeds.
        // Actually, 'Hello!' in base32 is JBSWY3DPEHPK3PXP.
        $this->assertEquals(6, strlen($code));
    }

    public function testGetQRCodeUrl(): void
    {
        $url = $this->service->getQRCodeUrl('admin', 'SECRET123', 'Jezebel');
        $this->assertEquals('otpauth://totp/admin?secret=SECRET123&issuer=Jezebel', $url);
    }
}
