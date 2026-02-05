<?php

namespace Jezebel\Infrastructure\Cache;

interface RedisClientAdapter
{
    public function get(string $key): ?string;
    public function set(string $key, string $value): void;
    public function setex(string $key, int $ttl, string $value): void;
    public function del(array $keys): int;
    public function exists(string $key): int;
    public function keys(string $pattern): array;
}
