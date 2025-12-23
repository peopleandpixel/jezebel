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

// Module Loader
$moduleLoader = new ModuleLoader(__DIR__ . '/../modules');
$moduleLoader->load();

// DI Container Setup
DI::getInstance(array_merge([
    ConfigService::class => function () use ($configService) {
        return $configService;
    },
    Config::class => function () use ($settings) {
        return new Config($settings);
    },
    'logger' => function (ContainerInterface $c) {
        return (new Logging())->logger;
    },
    Engine::class => function (ContainerInterface $c) {
        $config = $c->get(Config::class);
        $vite = $c->get(ViteAssetLoader::class);
        $csrf = $c->get(Guard::class);
        $translator = $c->get(Translator::class);
        
        $latte = new Engine();
        $latte->setTempDirectory($config->get('template.temp'));
        $latte->setAutoRefresh($config->get('template.auto_refresh'));
        $latte->setLoader(new \Latte\Loaders\FileLoader(__DIR__ . '/../templates'));
        
        $latte->addExtension(new \Latte\Essential\TranslatorExtension($translator));
        $latte->addFilter('translate', [$translator, 'translate']);
        $latte->addFunction('asset', [$vite, 'getAsset']);
        $latte->addFunction('css_assets', [$vite, 'getCssAssets']);
        $latte->addFunction('csrf_token', function () use ($csrf) {
            return [
                'nameKey' => $csrf->getTokenNameKey(),
                'valueKey' => $csrf->getTokenValueKey(),
                'name' => $csrf->getTokenName(),
                'value' => $csrf->getTokenValue(),
            ];
        });
        
        return $latte;
    },
    TemplateRenderer::class => function (ContainerInterface $c) {
        return new TemplateRenderer($c->get(Engine::class));
    },
    Guard::class => function (ContainerInterface $c) {
        $responseFactory = AppFactory::determineResponseFactory();
        return new Guard($responseFactory);
    },
    AuthMiddleware::class => function (ContainerInterface $c) {
        $authService = $c->get(AuthService::class);
        return new class($authService) extends AuthMiddleware {
            public function __construct(AuthService $authService) {
                parent::__construct($authService);
            }
            public function withRole(string $role): AuthMiddleware {
                $new = clone $this;
                $reflection = new ReflectionProperty(AuthMiddleware::class, 'requiredRole');
                $reflection->setValue($new, $role);
                return $new;
            }
        };
    },
    ViteAssetLoader::class => function (ContainerInterface $c) {
        $config = $c->get(Config::class);
        return new ViteAssetLoader(
            __DIR__ . '/../public/dist/.vite/manifest.json',
            $config->get('app.env') === 'production'
        );
    },
    Translator::class => function (ContainerInterface $c) {
        $locale = 'en';
        
        // 1. Check session
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['lang'])) {
            $locale = $_SESSION['lang'];
        } 
        // 2. Check cookie
        elseif (isset($_COOKIE['lang'])) {
            $locale = $_COOKIE['lang'];
        }
        // 3. Check browser language
        elseif (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
            $supported = ['de', 'en', 'fr', 'es', 'pt', 'pl', 'nl'];
            if (in_array($browserLang, $supported)) {
                $locale = $browserLang;
            }
        }

        return new Translator(__DIR__ . '/../config/lang', $locale);
    },
    HelpMiddleware::class => function (ContainerInterface $c) {
        return new HelpMiddleware();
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
    UpdateService::class => function (ContainerInterface $c) {
        return new UpdateService();
    },
    MonitoringService::class => function (ContainerInterface $c) {
        return new MonitoringService();
    },
    CertificateService::class => function (ContainerInterface $c) {
        return new CertificateService();
    },
    Fail2BanService::class => function (ContainerInterface $c) {
        return new Fail2BanService();
    },
    GeoIPService::class => function (ContainerInterface $c) {
        return new GeoIPService();
    },
    JwtService::class => function (ContainerInterface $c) {
        return new JwtService($c->get(ConfigService::class));
    },

    FirewallService::class => function (ContainerInterface $c) {
        return new FirewallService($c->get(GeoIPService::class));
    },
    BackupService::class => function (ContainerInterface $c) {
        return new BackupService($c->get(ConfigService::class));
    },
    AuthService::class => function (ContainerInterface $c) {
        return new AuthService($c->get(PDO::class));
    },
    AsteriskManager::class => function (ContainerInterface $c) {
        return new AsteriskManager($c->get(Config::class));
    },
    CDRService::class => function (ContainerInterface $c) {
        return new CDRService($c->get(PDO::class));
    },
    CDRController::class => function (ContainerInterface $c) {
        return new CDRController(
            $c->get(CDRService::class),
            $c->get(CDRImporter::class),
            $c->get(TemplateRenderer::class)
        );
    },
    AuthController::class => function (ContainerInterface $c) {
        return new AuthController($c->get(AuthService::class), $c->get(TemplateRenderer::class));
    },
    RingGroupService::class => function (ContainerInterface $c) {
        return new RingGroupService($c->get(PDO::class));
    },
    RingGroupController::class => function (ContainerInterface $c) {
        return new RingGroupController(
            $c->get(RingGroupService::class),
            $c->get(TemplateRenderer::class),
            $c->get(ConfigService::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class)
        );
    },
    QueueController::class => function (ContainerInterface $c) {
        return new QueueController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class)
        );
    },
    TimeService::class => function (ContainerInterface $c) {
        return new TimeService($c->get(PDO::class));
    },
    TimeController::class => function (ContainerInterface $c) {
        return new TimeController(
            $c->get(TimeService::class),
            $c->get(TemplateRenderer::class)
        );
    },
    ConferenceController::class => function (ContainerInterface $c) {
        return new ConferenceController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class)
        );
    },
    MoHController::class => function (ContainerInterface $c) {
        return new MoHController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class)
        );
    },
    PJSIPSettingsController::class => function (ContainerInterface $c) {
        return new PJSIPSettingsController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class)
        );
    },
    BlacklistService::class => function (ContainerInterface $c) {
        return new BlacklistService($c->get(PDO::class));
    },
    BlacklistController::class => function (ContainerInterface $c) {
        return new BlacklistController(
            $c->get(BlacklistService::class),
            $c->get(TemplateRenderer::class)
        );
    },
    ProvisioningEngine::class => function (ContainerInterface $c) {
        return new ProvisioningEngine(
            $c->get(Engine::class),
            $c->get(PDO::class)
        );
    },
    EpmController::class => function (ContainerInterface $c) {
        return new EpmController(
            $c->get(PDO::class),
            $c->get(TemplateRenderer::class),
            $c->get(ProvisioningEngine::class)
        );
    },
    DashboardController::class => function (ContainerInterface $c) {
        return new DashboardController(
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskManager::class),
            $c->get(ConfigService::class),
            $c->get(AsteriskConfig::class),
            $c->get(Fail2BanService::class),
            $c->get(GeoIPService::class)
        );
    },
    DialplanController::class => function (ContainerInterface $c) {
        return new DialplanController(
            $c->get(TemplateRenderer::class),
            $c->get(ConfigService::class),
            $c->get(AsteriskConfig::class)
        );
    },
    UCPController::class => function (ContainerInterface $c) {
        return new UCPController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class),
            $c->get(CDRService::class),
            $c->get(JwtService::class)
        );
    },
    SearchController::class => function (ContainerInterface $c) {
        return new SearchController(
            $c->get(ConfigService::class),
            $c->get(AsteriskConfig::class)
        );
    },
    MonitoringApiController::class => function (ContainerInterface $c) {
        return new MonitoringApiController($c->get(AsteriskManager::class));
    },
    MaintenanceController::class => function (ContainerInterface $c) {
        return new MaintenanceController(
            $c->get(BackupService::class),
            $c->get(FirewallService::class),
            $c->get(Fail2BanService::class),
            $c->get(CertificateService::class),
            $c->get(MonitoringService::class),
            $c->get(UpdateService::class),
            $c->get(TemplateRenderer::class)
        );
    }
], $moduleLoader->getDefinitions()));

$container = DI::$container;

AppFactory::setContainer($container);
$app = AppFactory::create();

// Sessions
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$app->add($container->get(HelpMiddleware::class));
$app->addRoutingMiddleware();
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

