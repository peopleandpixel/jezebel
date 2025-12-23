<?php

namespace Jezebel\Infrastructure\Config;

class Config
{
    private array $settings = [];

    public function __construct(array $settings = [])
    {
        $this->settings = $settings;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $keys = explode('.', $key);
        $value = $this->settings;

        foreach ($keys as $part) {
            if (!is_array($value) || !isset($value[$part])) {
                return $default;
            }
            $value = $value[$part];
        }

        return $value;
    }

    public function has(string $key): bool
    {
        $keys = explode('.', $key);
        $value = $this->settings;

        foreach ($keys as $part) {
            if (!is_array($value) || !isset($value[$part])) {
                return false;
            }
            $value = $value[$part];
        }

        return true;
    }
}
