<?php

use Jezebel\App\Controllers\SearchController;
use Jezebel\App\Controllers\Api\MonitoringApiController;
use Jezebel\App\Controllers\AuthController;
use Jezebel\App\Controllers\CDRController;
use Jezebel\App\Controllers\DashboardController;
use Jezebel\App\Controllers\DialplanController;
use Jezebel\App\Controllers\QueueController;
use Jezebel\App\Controllers\RingGroupController;
use Jezebel\App\Controllers\UCPController;
use Jezebel\App\Controllers\TimeController;
use Jezebel\App\Controllers\ConferenceController;
use Jezebel\App\Controllers\MoHController;
use Jezebel\App\Controllers\PJSIPSettingsController;
use Jezebel\App\Controllers\BlacklistController;
use Jezebel\App\Controllers\EpmController;
use Jezebel\Core\EPM\ProvisioningEngine;
use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Core\Asterisk\RingGroupService;
use Jezebel\Core\Asterisk\TimeService;
use Jezebel\Core\Asterisk\BlacklistService;
use Jezebel\Core\Maintenance\BackupService;
use Jezebel\Core\Maintenance\CertificateService;
use Jezebel\Core\Maintenance\Fail2BanService;
use Jezebel\Core\Maintenance\FirewallService;
use Jezebel\Infrastructure\Security\GeoIPService;
use Jezebel\Infrastructure\Security\JwtService;
use Jezebel\Core\Maintenance\MonitoringService;
use Jezebel\Core\Maintenance\UpdateService;
use Jezebel\Core\Auth\AuthService;
use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Core\CDR\CDRImporter;
use Jezebel\Core\CDR\CDRService;
use Jezebel\Core\Core;
use Jezebel\Infrastructure\Config\Config;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\DI\DI;
use Jezebel\Infrastructure\I18n\Translator;
use Jezebel\Infrastructure\Logging\Logging;
use Jezebel\Infrastructure\Middleware\AuthMiddleware;
use Jezebel\Infrastructure\Module\ModuleLoader;
use Jezebel\Infrastructure\Middleware\HelpMiddleware;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Infrastructure\Renderer\ViteAssetLoader;
use Latte\Engine;
use Psr\Container\ContainerInterface;
use Slim\Csrf\Guard;
use Slim\Factory\AppFactory;

require_once __DIR__ . '/../vendor/autoload.php';

// Load settings
$defaultsFile = __DIR__ . '/../config/defaults.php';
$localConfigFile = __DIR__ . '/../config/local.php';
$configService = new ConfigService($defaultsFile, $localConfigFile);
$settings = $configService->getSettings();

// Sessions
if ($settings['cache']['driver'] === 'redis') {
    $redisConf = $settings['cache']['redis'];
    ini_set('session.save_handler', 'redis');
    $auth = $redisConf['password'] ? "?auth=" . rawurlencode($redisConf['password']) : "";
    ini_set('session.save_path', "tcp://{$redisConf['host']}:{$redisConf['port']}{$auth}");
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Module Loader
$moduleLoader = new ModuleLoader(__DIR__ . '/../modules');
$moduleLoader->load();

// DI Container Setup
$containerFactory = require __DIR__ . '/../config/container.php';
$container = $containerFactory($configService, $moduleLoader);
DI::$container = $container;

AppFactory::setContainer($container);
$app = AppFactory::create();

$app->addRoutingMiddleware();
$app->add($container->get(HelpMiddleware::class));
$app->addBodyParsingMiddleware();
$app->add($container->get(Guard::class));

$errorMiddleware = $app->addErrorMiddleware($settings['app']['debug'] ?? false, true, true);
$errorMiddleware->setDefaultErrorHandler(function ($request, $exception, $displayErrorDetails, $logErrors, $logErrorDetails) use ($app) {
    $uri = $request->getUri()->getPath();
    $container = $app->getContainer();
    $logger = $container->get('logger');
    
    if ($exception instanceof \Slim\Exception\HttpNotFoundException) {
        $logger->error("404 Not Found: " . $uri);
    } else {
        $logger->error($exception->getMessage(), [
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString()
        ]);
    }

    $response = $app->getResponseFactory()->createResponse();
    
    if ($exception instanceof \Slim\Exception\HttpNotFoundException) {
        $response->getBody()->write('404 Not Found');
        return $response->withStatus(404);
    }

    $response->getBody()->write('500 Internal Server Error');
    return $response->withStatus(500);
});

// Routes
$routes = require __DIR__ . '/../config/routes.php';
$routes($app);

$moduleLoader->registerRoutes($app);
$moduleLoader->boot($container);

$app->run();

