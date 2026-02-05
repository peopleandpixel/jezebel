<?php

namespace Jezebel\Tests\Infrastructure\Cache;

use Jezebel\Infrastructure\Cache\RedisCache;
use PHPUnit\Framework\TestCase;
use Jezebel\Infrastructure\Cache\RedisClientAdapter;

class RedisCacheTest extends TestCase
{
    private $clientAdapter;
    private RedisCache $cache;

    protected function setUp(): void
    {
        $this->clientAdapter = $this->createMock(RedisClientAdapter::class);
        $this->cache = new RedisCache($this->clientAdapter, 'test:');
    }

    public function testSetAndGet(): void
    {
        $this->clientAdapter->expects($this->once())
            ->method('get')
            ->with('test:key')
            ->willReturn(serialize('value'));

        $this->assertEquals('value', $this->cache->get('key'));
    }

    public function testSetWithTtl(): void
    {
        $this->clientAdapter->expects($this->once())
            ->method('setex')
            ->with('test:key', 3600, serialize('value'));

        $this->cache->set('key', 'value', 3600);
    }

    public function testDelete(): void
    {
        $this->clientAdapter->expects($this->once())
            ->method('del')
            ->with(['test:key'])
            ->willReturn(1);

        $this->assertTrue($this->cache->delete('key'));
    }
}
