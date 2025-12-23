<?php

namespace Jezebel\Tests\Infrastructure;

use Jezebel\Infrastructure\Config\Config;
use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    public function testGetNestedValue(): void
    {
        $settings = [
            'app' => [
                'name' => 'Jezebel',
                'version' => '1.0.0'
            ]
        ];
        $config = new Config($settings);

        $this->assertEquals('Jezebel', $config->get('app.name'));
        $this->assertEquals('1.0.0', $config->get('app.version'));
    }

    public function testGetDefaultValue(): void
    {
        $config = new Config([]);
        $this->assertEquals('default', $config->get('non.existent', 'default'));
    }

    public function testHasKey(): void
    {
        $settings = ['foo' => ['bar' => 'baz']];
        $config = new Config($settings);

        $this->assertTrue($config->has('foo.bar'));
        $this->assertFalse($config->has('foo.qux'));
    }
}
