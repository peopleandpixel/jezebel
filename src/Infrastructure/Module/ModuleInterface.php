<?php

namespace Jezebel\Infrastructure\Module;

use Slim\App;
use Psr\Container\ContainerInterface;

interface ModuleInterface
{
    /**
     * Get the unique name of the module.
     */
    public function getName(): string;

    /**
     * Register services in the DI container.
     * Returns an array of definitions for PHP-DI.
     */
    public function getDefinitions(): array;

    /**
     * Register routes in the Slim application.
     */
    public function registerRoutes(App $app): void;

    /**
     * Perform any initialization after the container is built.
     */
    public function boot(ContainerInterface $container): void;
}
