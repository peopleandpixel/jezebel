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

        if (!array_all($keys, function ($part) use (&$value) {
            if (!is_array($value) || !isset($value[$part])) {
                return false;
            }
            $value = $value[$part];
            return true;
        })) {
            return $default;
        }

        return $value;
    }

    public function has(string $key): bool
    {
        $keys = explode('.', $key);
        $value = $this->settings;

        return array_all($keys, function ($part) use (&$value) {
            if (!is_array($value) || !isset($value[$part])) {
                return false;
            }
            $value = $value[$part];
            return true;
        });
    }
}
