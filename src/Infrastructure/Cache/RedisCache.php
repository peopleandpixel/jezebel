<?php

namespace Jezebel\Infrastructure\Cache;

class RedisCache implements CacheInterface
{
    public function __construct(
        private RedisClientAdapter $client,
        private string $prefix = 'jezebel:'
    ) {
    }

    public function get(string $key): mixed
    {
        $value = $this->client->get($this->prefix . $key);
        return $value !== null ? unserialize($value) : null;
    }

    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        $serialized = serialize($value);
        if ($ttl) {
            $this->client->setex($this->prefix . $key, $ttl, $serialized);
        } else {
            $this->client->set($this->prefix . $key, $serialized);
        }
        return true;
    }

    public function delete(string $key): bool
    {
        return (bool)$this->client->del([$this->prefix . $key]);
    }

    public function has(string $key): bool
    {
        return (bool)$this->client->exists($this->prefix . $key);
    }

    public function clear(): bool
    {
        $keys = $this->client->keys($this->prefix . '*');
        if (!empty($keys)) {
            $this->client->del($keys);
        }
        return true;
    }
}
