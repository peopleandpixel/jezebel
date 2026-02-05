<?php

namespace Jezebel\Tests\Infrastructure\Cache;

use Jezebel\Infrastructure\Cache\FileCache;
use PHPUnit\Framework\TestCase;

class FileCacheTest extends TestCase
{
    private string $cacheDir;
    private FileCache $cache;

    protected function setUp(): void
    {
        $this->cacheDir = __DIR__ . '/../../../tmp/test_cache';
        $this->cache = new FileCache($this->cacheDir);
    }

    protected function tearDown(): void
    {
        $this->cache->clear();
        if (is_dir($this->cacheDir)) {
            rmdir($this->cacheDir);
        }
    }

    public function testSetAndGet(): void
    {
        $this->cache->set('test_key', 'test_value');
        $this->assertEquals('test_value', $this->cache->get('test_key'));
    }

    public function testGetNonExistent(): void
    {
        $this->assertNull($this->cache->get('non_existent'));
    }

    public function testDelete(): void
    {
        $this->cache->set('to_delete', 'value');
        $this->cache->delete('to_delete');
        $this->assertNull($this->cache->get('to_delete'));
    }

    public function testExpiration(): void
    {
        $this->cache->set('expires', 'value', -1); // Already expired
        $this->assertNull($this->cache->get('expires'));
    }

    public function testClear(): void
    {
        $this->cache->set('key1', 'val1');
        $this->cache->set('key2', 'val2');
        $this->cache->clear();
        $this->assertNull($this->cache->get('key1'));
        $this->assertNull($this->cache->get('key2'));
    }
}
