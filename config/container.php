<?php

use DI\ContainerBuilder;
use Jezebel\Infrastructure\Config\Config;
use Jezebel\Core\Queue\QueueService;
use Jezebel\Core\Queue\TaskWorker;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\I18n\Translator;
use Jezebel\Infrastructure\Logging\Logging;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Infrastructure\Renderer\ViteAssetLoader;
use Jezebel\Infrastructure\Module\ModuleLoader;
use Jezebel\Infrastructure\Cache\CacheInterface;
use Jezebel\Infrastructure\Cache\FileCache;
use Jezebel\Infrastructure\Cache\RedisCache;
use Jezebel\Infrastructure\Cache\PredisClientAdapter;
use Jezebel\Core\CDR\CDRImporter;
use Jezebel\Core\Maintenance\UpdateService;
use Jezebel\Core\Maintenance\MonitoringService;
use Jezebel\Core\Maintenance\CertificateService;
use Jezebel\Core\Maintenance\Fail2BanService;
use Jezebel\Infrastructure\Security\GeoIPService;
use Jezebel\Infrastructure\Security\GeoIPUpdaterService;
use Jezebel\Infrastructure\Security\AuditLogService;
use Jezebel\Infrastructure\Security\JwtService;
use Jezebel\Infrastructure\Security\TwoFactorService;
use Jezebel\Infrastructure\Security\UserPreferenceService;
use Jezebel\Infrastructure\Validation\ValidationService;
use Jezebel\Infrastructure\Validation\ValidatorInterface;
use Jezebel\Core\Maintenance\FirewallService;
use Jezebel\Core\Maintenance\BackupService;
use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Core\CDR\CDRService;
use Jezebel\App\Controllers\MaintenanceController;
use Jezebel\App\Controllers\ConfigController;
use Jezebel\App\Controllers\CDRController;
use Jezebel\App\Controllers\AuthController;
use Jezebel\Core\Asterisk\RingGroupService;
use Jezebel\App\Controllers\RingGroupController;
use Jezebel\App\Controllers\QueueController;
use Jezebel\Core\Asterisk\TimeService;
use Jezebel\App\Controllers\TimeController;
use Jezebel\App\Controllers\ConferenceController;
use Jezebel\App\Controllers\MoHController;
use Jezebel\App\Controllers\PJSIPSettingsController;
use Jezebel\Core\Asterisk\BlacklistService;
use Jezebel\App\Controllers\BlacklistController;
use Jezebel\Core\EPM\ProvisioningEngine;
use Jezebel\App\Controllers\EpmController;
use Jezebel\App\Controllers\DashboardController;
use Jezebel\App\Controllers\DialplanController;
use Jezebel\App\Controllers\UCPController;
use Jezebel\App\Controllers\SearchController;
use Jezebel\App\Controllers\Api\DashboardApiController;
use Jezebel\App\Controllers\Api\MonitoringApiController;
use Jezebel\App\Controllers\Api\HealthApiController;
use Jezebel\Infrastructure\Middleware\AuthMiddleware;
use Jezebel\Infrastructure\Middleware\RateLimitMiddleware;
use Jezebel\Core\Auth\AuthService;
use Jezebel\Infrastructure\Middleware\HelpMiddleware;
use Jezebel\Core\Maintenance\SystemHealthService;
use Jezebel\Core\Asterisk\AsteriskARI;
use Jezebel\Infrastructure\WebSocket\AmiEventBroadcaster;
use Jezebel\App\Controllers\TrunkController;
use Jezebel\App\Controllers\ExtensionController;
use Jezebel\App\Controllers\RouteController;
use Latte\Engine;
use Psr\Container\ContainerInterface;
use Slim\Csrf\Guard;
use Slim\Factory\AppFactory;

return function (ConfigService $configService, ModuleLoader $moduleLoader) {
    $settings = $configService->getSettings();
    $builder = new ContainerBuilder();

    $builder->addDefinitions(array_merge([
        ConfigService::class => fn() => $configService,
        Config::class => fn() => new Config($settings),
        'logger' => fn() => (new Logging())->logger,
        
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
            // Also provide it as a variable just in case
            $latte->addFunction('csrf_token_data', function () use ($csrf) {
                return [
                    'nameKey' => $csrf->getTokenNameKey(),
                    'valueKey' => $csrf->getTokenValueKey(),
                    'name' => $csrf->getTokenName(),
                    'value' => $csrf->getTokenValue(),
                ];
            });
            
            return $latte;
        },
        
        TemplateRenderer::class => fn(ContainerInterface $c) => new TemplateRenderer($c->get(Engine::class)),
        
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
                    $clone = clone $this;
                    $clone->requiredRole = $role;
                    return $clone;
                }
            };
        },
        RateLimitMiddleware::class => function (ContainerInterface $c) {
            return new RateLimitMiddleware($c->get(CacheInterface::class));
        },
        ViteAssetLoader::class => function (ContainerInterface $c) {
            $config = $c->get(Config::class);
            return new ViteAssetLoader(
                __DIR__ . '/../public/dist/.vite/manifest.json',
                $config->get('app.env') === 'production'
            );
        },

        CacheInterface::class => function (ContainerInterface $c) {
            $config = $c->get(Config::class);
            $cacheConfig = $config->get('cache');

            if ($cacheConfig['driver'] === 'redis') {
                $client = new \Predis\Client([
                    'scheme' => 'tcp',
                    'host'   => $cacheConfig['redis']['host'],
                    'port'   => $cacheConfig['redis']['port'],
                    'password' => $cacheConfig['redis']['password'],
                    'database' => $cacheConfig['redis']['database'],
                ]);
                $adapter = new PredisClientAdapter($client);
                return new RedisCache($adapter);
            }

            return new FileCache($cacheConfig['path']);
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
        PDO::class => fn(ContainerInterface $c) => $c->get('pdo.local'),
        CDRImporter::class => fn(ContainerInterface $c) => new CDRImporter($c->get('pdo.remote'), $c->get('pdo.local')),
        UpdateService::class => fn() => new UpdateService(),
        MonitoringService::class => fn() => new MonitoringService(),
        CertificateService::class => fn() => new CertificateService(),
        Fail2BanService::class => fn() => new Fail2BanService(),
        GeoIPService::class => function (ContainerInterface $c) {
            $config = $c->get(Config::class);
            return new GeoIPService($config->get('geoip.database_path'));
        },
        GeoIPUpdaterService::class => function (ContainerInterface $c) {
            $config = $c->get(Config::class);
            return new GeoIPUpdaterService($config->get('geoip'), $c->get('logger'));
        },
        JwtService::class => fn(ContainerInterface $c) => new JwtService($c->get(ConfigService::class)),
        TwoFactorService::class => fn() => new TwoFactorService(),
        FirewallService::class => fn(ContainerInterface $c) => new FirewallService($c->get(GeoIPService::class)),
        BackupService::class => fn(ContainerInterface $c) => new BackupService($c->get(ConfigService::class)),

        QueueService::class => fn(ContainerInterface $c) => new QueueService($c->get(PDO::class)),
        TaskWorker::class => fn(ContainerInterface $c) => new TaskWorker(
            $c->get(QueueService::class),
            $c->get(BackupService::class),
            $c->get(UpdateService::class),
            $c->get(GeoIPUpdaterService::class),
            $c->get(CDRImporter::class),
            $c->get('logger')
        ),
        AuditLogService::class => fn(ContainerInterface $c) => new AuditLogService($c->get(PDO::class)),
        UserPreferenceService::class => fn(ContainerInterface $c) => new UserPreferenceService($c->get(PDO::class)),
        ValidatorInterface::class => fn() => new ValidationService(),
        AuthService::class => fn(ContainerInterface $c) => new AuthService($c->get(PDO::class)),
        AsteriskManager::class => fn(ContainerInterface $c) => new AsteriskManager($c->get(Config::class)),
        AsteriskConfig::class => function (ContainerInterface $c) {
            $config = $c->get(Config::class);
            return new AsteriskConfig(
                $config->get('template.temp') . '/../asterisk_config',
                $c->get(CacheInterface::class)
            );
        },
        CDRService::class => fn(ContainerInterface $c) => new CDRService($c->get(PDO::class)),
        CDRController::class => fn(ContainerInterface $c) => new CDRController(
            $c->get(CDRService::class),
            $c->get(QueueService::class),
            $c->get(TemplateRenderer::class)
        ),
        ConfigController::class => fn(ContainerInterface $c) => new ConfigController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AuthService::class),
            $c->get(TwoFactorService::class),
            $c->get(AuditLogService::class)
        ),
        AuthController::class => fn(ContainerInterface $c) => new AuthController(
            $c->get(AuthService::class),
            $c->get(TemplateRenderer::class),
            $c->get(TwoFactorService::class),
            $c->get(AuditLogService::class)
        ),
        RingGroupService::class => fn(ContainerInterface $c) => new RingGroupService($c->get(PDO::class)),
        RingGroupController::class => fn(ContainerInterface $c) => new RingGroupController(
            $c->get(RingGroupService::class),
            $c->get(TemplateRenderer::class),
            $c->get(ConfigService::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class)
        ),
        QueueController::class => fn(ContainerInterface $c) => new QueueController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class)
        ),
        TimeService::class => fn(ContainerInterface $c) => new TimeService($c->get(PDO::class)),
        TimeController::class => fn(ContainerInterface $c) => new TimeController(
            $c->get(TimeService::class),
            $c->get(TemplateRenderer::class)
        ),
        ConferenceController::class => fn(ContainerInterface $c) => new ConferenceController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class)
        ),
        MoHController::class => fn(ContainerInterface $c) => new MoHController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class)
        ),
        PJSIPSettingsController::class => fn(ContainerInterface $c) => new PJSIPSettingsController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class)
        ),
        BlacklistService::class => fn(ContainerInterface $c) => new BlacklistService($c->get(PDO::class)),
        BlacklistController::class => fn(ContainerInterface $c) => new BlacklistController(
            $c->get(BlacklistService::class),
            $c->get(TemplateRenderer::class)
        ),
        ProvisioningEngine::class => fn(ContainerInterface $c) => new ProvisioningEngine(
            $c->get(Engine::class),
            $c->get(PDO::class)
        ),
        EpmController::class => fn(ContainerInterface $c) => new EpmController(
            $c->get(PDO::class),
            $c->get(TemplateRenderer::class),
            $c->get(ProvisioningEngine::class)
        ),
        DashboardController::class => fn(ContainerInterface $c) => new DashboardController(
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskManager::class),
            $c->get(ConfigService::class),
            $c->get(AsteriskConfig::class),
            $c->get(Fail2BanService::class),
            $c->get(GeoIPService::class),
            $c->get(SystemHealthService::class)
        ),
        DialplanController::class => fn(ContainerInterface $c) => new DialplanController(
            $c->get(TemplateRenderer::class),
            $c->get(ConfigService::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class)
        ),
        UCPController::class => fn(ContainerInterface $c) => new UCPController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(AsteriskManager::class),
            $c->get(CDRService::class),
            $c->get(JwtService::class)
        ),
        ExtensionController::class => fn(ContainerInterface $c) => new ExtensionController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(PDO::class),
            $c->get(AuditLogService::class),
            $c->get(ValidatorInterface::class)
        ),
        TrunkController::class => fn(ContainerInterface $c) => new TrunkController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(PDO::class),
            $c->get(ValidatorInterface::class)
        ),
        RouteController::class => fn(ContainerInterface $c) => new RouteController(
            $c->get(ConfigService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AsteriskConfig::class),
            $c->get(PDO::class)
        ),
        SearchController::class => fn(ContainerInterface $c) => new SearchController(
            $c->get(ConfigService::class),
            $c->get(AsteriskConfig::class),
            $c->get(PDO::class)
        ),
        MaintenanceController::class => fn(ContainerInterface $c) => new MaintenanceController(
            $c->get(BackupService::class),
            $c->get(FirewallService::class),
            $c->get(Fail2BanService::class),
            $c->get(CertificateService::class),
            $c->get(MonitoringService::class),
            $c->get(UpdateService::class),
            $c->get(QueueService::class),
            $c->get(TemplateRenderer::class),
            $c->get(AuditLogService::class)
        ),
        DashboardApiController::class => fn(ContainerInterface $c) => new DashboardApiController(
            $c->get(AsteriskManager::class),
            $c->get(ConfigService::class),
            $c->get(AsteriskConfig::class),
            $c->get(Fail2BanService::class),
            $c->get(GeoIPService::class),
            $c->get(UserPreferenceService::class)
        ),
        MonitoringApiController::class => fn(ContainerInterface $c) => new MonitoringApiController($c->get(AsteriskManager::class)),
        HealthApiController::class => fn(ContainerInterface $c) => new HealthApiController($c->get(SystemHealthService::class)),
        SystemHealthService::class => fn(ContainerInterface $c) => new SystemHealthService(
            $c->get(AsteriskManager::class),
            $c->get(AsteriskARI::class),
            $c->get(PDO::class),
            $c->get(MonitoringService::class)
        ),
        AsteriskARI::class => fn(ContainerInterface $c) => new AsteriskARI($c->get(Config::class)),
        AmiEventBroadcaster::class => fn(ContainerInterface $c) => new AmiEventBroadcaster($c->get(AsteriskManager::class)),
        HelpMiddleware::class => fn() => new HelpMiddleware(),
    ], $moduleLoader->getDefinitions()));

    return $builder->build();
};
