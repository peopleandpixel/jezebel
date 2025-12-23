<?php

namespace Jezebel\Infrastructure\Module;

use Slim\App;
use Psr\Container\ContainerInterface;
use Jezebel\Infrastructure\Logging\Logging;

class ModuleLoader
{
    /** @var ModuleInterface[] */
    private array $modules = [];
    private string $modulesPath;

    public function __construct(string $modulesPath)
    {
        $this->modulesPath = $modulesPath;
    }

    public function load(): void
    {
        if (!is_dir($this->modulesPath)) {
            return;
        }

        foreach (scandir($this->modulesPath) as $dir) {
            if ($dir === '.' || $dir === '..') {
                continue;
            }

            $moduleDir = $this->modulesPath . '/' . $dir;
            if (!is_dir($moduleDir)) {
                continue;
            }

            $manifestFile = $moduleDir . '/module.php';
            if (file_exists($manifestFile)) {
                $module = require $manifestFile;
                if ($module instanceof ModuleInterface) {
                    $this->modules[] = $module;
                }
            }
        }
    }

    public function getDefinitions(): array
    {
        $definitions = [];
        foreach ($this->modules as $module) {
            $definitions = array_merge($definitions, $module->getDefinitions());
        }
        return $definitions;
    }

    public function registerRoutes(App $app): void
    {
        foreach ($this->modules as $module) {
            $module->registerRoutes($app);
        }
    }

    public function boot(ContainerInterface $container): void
    {
        foreach ($this->modules as $module) {
            $module->boot($container);
        }
    }

    /**
     * @return ModuleInterface[]
     */
    public function getModules(): array
    {
        return $this->modules;
    }
}
