<?php

use Jezebel\Core\CDR\CDRImporter;
use Jezebel\Infrastructure\DI\DI;
use Jezebel\Infrastructure\Config\Config;
use Jezebel\Infrastructure\Logging\Logging;
use Jezebel\Infrastructure\Renderer\ViteAssetLoader;
use Psr\Container\ContainerInterface;
use Slim\Csrf\Guard;
use Slim\Factory\AppFactory;
use Latte\Engine;
use Jezebel\Core\Auth\AuthService;
use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Core\CDR\CDRService;
use Jezebel\App\Controllers\CDRController;
use Jezebel\App\Controllers\AuthController;
use Jezebel\Infrastructure\Middleware\AuthMiddleware;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;

require_once __DIR__ . '/../vendor/autoload.php';

// Load settings
$settings = require __DIR__ . '/../config/defaults.php';

// DI Container Setup (reusing logic from public/index.php but stripped down for CLI if needed, or just include it)
// Actually, it's better to have a common bootstrap for DI.
// For now, I'll just replicate what's in index.php to ensure all dependencies are met for the Importer.

DI::getInstance([
    Config::class => function () use ($settings) {
        return new Config($settings);
    },
    'pdo.local' => function (ContainerInterface $c) {
        $config = $c->get(Config::class);
        $db = $config->get('db');

        if ($db['driver'] === 'sqlite') {
            $dsn = "sqlite:{$db['database']}";
            return new PDO($dsn, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        }

        $dsn = "{$db['driver']}:host={$db['host']};dbname={$db['database']};charset=utf8mb4";
        return new PDO($dsn, $db['username'], $db['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    },
    'pdo.remote' => function (ContainerInterface $c) {
        $config = $c->get(Config::class);
        $cdrDb = $config->get('asterisk.cdr_db');

        if ($cdrDb && isset($cdrDb['host'])) {
            $dsn = "{$cdrDb['driver']}:host={$cdrDb['host']};dbname={$cdrDb['database']};charset=utf8mb4";
            return new PDO($dsn, $cdrDb['username'], $cdrDb['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 5, // 5 second timeout for CDR DB
            ]);
        }
        return null;
    },
    PDO::class => function (ContainerInterface $c) {
        return $c->get('pdo.local');
    },
    CDRImporter::class => function (ContainerInterface $c) {
        return new CDRImporter($c->get('pdo.remote'), $c->get('pdo.local'));
    },
]);

$container = DI::$container;
$importer = $container->get(CDRImporter::class);

echo "Starting CDR import...\n";
$imported = $importer->import();
echo "Imported $imported records.\n";
