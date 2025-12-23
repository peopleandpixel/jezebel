<?php

namespace Jezebel\Infrastructure\Singleton;

use Exception;

trait SingletonTrait
{

    private static ?self $instance = null;

    private array $config = [];

    /**
     * @throws Exception
     */
    public static function getInstance(array $config = []) : self {
        if (self::$instance === null) {
            if ($config === null) {
                throw new Exception("Configuration required for first instantiation");
            }
            self::$instance = new self($config);
        }
        return self::$instance;
    }

    private function __clone() {}
    public function __wakeup() {}
}