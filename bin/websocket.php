<?php

use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\DI\DI;
use Jezebel\Infrastructure\Module\ModuleLoader;
use Jezebel\Infrastructure\WebSocket\AmiEventBroadcaster;
use Jezebel\Core\Asterisk\AsteriskManager;
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use React\EventLoop\Loop;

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

$ami = $container->get(AsteriskManager::class);
$broadcaster = $container->get(AmiEventBroadcaster::class);

$loop = Loop::get();

try {
    echo "Connecting to AMI...\n";
    $ami->connect();
    $client = $ami->getClient();
    
    // Register the broadcaster as an AMI listener
    $client->registerEventListener($broadcaster);
    
    // Create a periodic timer to process AMI events
    $loop->addPeriodicTimer(0.1, function() use ($client) {
        $client->process();
    });

    $port = $configService->getSettings()['asterisk']['ami']['ws_port'] ?? 8081;

    $server = IoServer::factory(
        new HttpServer(
            new WsServer(
                $broadcaster
            )
        ),
        $port
    );

    echo "WebSocket server started on port {$port}...\n";
    $server->run();

} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
