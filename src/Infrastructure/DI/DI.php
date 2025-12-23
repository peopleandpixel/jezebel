<?php

namespace Jezebel\Infrastructure\DI;

use DI\Container;
use Jezebel\Infrastructure\Singleton\SingletonInterface;
use Jezebel\Infrastructure\Singleton\SingletonTrait;

class DI implements SingletonInterface
{

    use SingletonTrait;

    public static Container $container;


    public static function getInstance(array $config = []): SingletonInterface
    {
        if (self::$instance === null) {
            self::$instance = new self();
            $builder = new \DI\ContainerBuilder();
            if (!empty($config)) {
                $builder->addDefinitions($config);
            }
            self::$container = $builder->build();
        }
        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }
}