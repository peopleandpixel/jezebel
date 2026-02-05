<?php

namespace Jezebel\Infrastructure\Cache;

class FileCache implements CacheInterface
{
    public function __construct(
        private string $cacheDir
    ) {
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0775, true);
        }
    }

    private function getFilePath(string $key): string
    {
        return $this->cacheDir . '/' . md5($key) . '.cache';
    }

    public function get(string $key): mixed
    {
        $path = $this->getFilePath($key);
        if (!file_exists($path)) {
            return null;
        }

        $content = file_get_contents($path);
        $data = unserialize($content);

        if ($data['expires'] !== null && $data['expires'] < time()) {
            unlink($path);
            return null;
        }

        return $data['value'];
    }

    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        $path = $this->getFilePath($key);
        $data = [
            'expires' => $ttl ? time() + $ttl : null,
            'value' => $value
        ];

        return file_put_contents($path, serialize($data)) !== false;
    }

    public function delete(string $key): bool
    {
        $path = $this->getFilePath($key);
        if (file_exists($path)) {
            return unlink($path);
        }
        return true;
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    public function clear(): bool
    {
        $files = glob($this->cacheDir . '/*.cache');
        foreach ($files as $file) {
            unlink($file);
        }
        return true;
    }
}
