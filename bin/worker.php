<?php

use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\DI\DI;
use Jezebel\Infrastructure\Module\ModuleLoader;
use Jezebel\Core\Queue\TaskWorker;

require_once __DIR__ . '/../vendor/autoload.php';

// Load settings
$defaultsFile = __DIR__ . '/../config/defaults.php';
$localConfigFile = __DIR__ . '/../config/local.php';
$configService = new ConfigService($defaultsFile, $localConfigFile);

// Module Loader
$moduleLoader = new ModuleLoader(__DIR__ . '/../modules');
$moduleLoader->load();

// DI Container Setup
$containerFactory = require __DIR__ . '/../config/container.php';
$container = $containerFactory($configService, $moduleLoader);
DI::$container = $container;

$worker = $container->get(TaskWorker::class);

echo "Task Worker started...\n";
if (in_array('--once', $argv)) {
    $worker->processOnce();
} else {
    $worker->run();
}
