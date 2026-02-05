<?php

namespace Jezebel\Infrastructure\Cache;

class PredisClientAdapter implements RedisClientAdapter
{
    public function __construct(private \Predis\Client $client)
    {
    }

    public function get(string $key): ?string
    {
        return $this->client->get($key);
    }

    public function set(string $key, string $value): void
    {
        $this->client->set($key, $value);
    }

    public function setex(string $key, int $ttl, string $value): void
    {
        $this->client->setex($key, $ttl, $value);
    }

    public function del(array $keys): int
    {
        return (int)$this->client->del($keys);
    }

    public function exists(string $key): int
    {
        return (int)$this->client->exists($key);
    }

    public function keys(string $pattern): array
    {
        return $this->client->keys($pattern);
    }
}
