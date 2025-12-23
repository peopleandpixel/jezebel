<?php

namespace Jezebel\Tests\Infrastructure;

use Jezebel\Infrastructure\DI\DI;
use PHPUnit\Framework\TestCase;

class DITest extends TestCase
{
    protected function setUp(): void
    {
        DI::reset();
    }

    public function testDIContainerInitialization(): void
    {
        $di = DI::getInstance();
        $this->assertInstanceOf(DI::class, $di);
        $this->assertNotNull(DI::$container);
    }

    public function testDIProvidesDefinitions(): void
    {
        DI::getInstance(['test_key' => 'test_value']);
        $this->assertEquals('test_value', DI::$container->get('test_key'));
    }
}
