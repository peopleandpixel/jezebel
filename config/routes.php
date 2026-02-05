<?php

use Jezebel\App\Controllers\Api\DashboardApiController;
use Jezebel\Infrastructure\Middleware\RateLimitMiddleware;
use Jezebel\App\Controllers\SearchController;
use Jezebel\App\Controllers\Api\MonitoringApiController;
use Jezebel\App\Controllers\Api\HealthApiController;
use Jezebel\App\Controllers\AuthController;
use Jezebel\App\Controllers\CDRController;
use Jezebel\App\Controllers\ConfigController;
use Jezebel\App\Controllers\DashboardController;
use Jezebel\App\Controllers\DialplanController;
use Jezebel\App\Controllers\ExtensionController;
use Jezebel\App\Controllers\IVRController;
use Jezebel\App\Controllers\MonitoringController;
use Jezebel\App\Controllers\QueueController;
use Jezebel\App\Controllers\RingGroupController;
use Jezebel\App\Controllers\TimeController;
use Jezebel\App\Controllers\ConferenceController;
use Jezebel\App\Controllers\MoHController;
use Jezebel\App\Controllers\PJSIPSettingsController;
use Jezebel\App\Controllers\RecordingController;
use Jezebel\App\Controllers\FaxController;
use Jezebel\App\Controllers\WebhookController;
use Jezebel\App\Controllers\BlacklistController;
use Jezebel\App\Controllers\EpmController;
use Jezebel\App\Controllers\RouteController;
use Jezebel\App\Controllers\TrunkController;
use Jezebel\App\Controllers\VoicemailController;
use Jezebel\App\Controllers\MaintenanceController;
use Jezebel\App\Controllers\UCPController;
use Jezebel\App\Controllers\WizardController;
use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Infrastructure\Middleware\AuthMiddleware;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $container = $app->getContainer();

    $app->get('/', function ($request, $response) {
        if (isset($_SESSION['user'])) {
            if ($_SESSION['user']['role'] === 'admin') {
                return $response->withHeader('Location', '/dashboard')->withStatus(302);
            }
            return $response->withHeader('Location', '/ucp')->withStatus(302);
        }
        return $response->withHeader('Location', '/login')->withStatus(302);
    });

    $app->get('/login', [AuthController::class, 'showLogin']);
    $app->post('/login', [AuthController::class, 'login']);
    $app->get('/login/2fa', [AuthController::class, 'showTwoFactor']);
    $app->post('/login/2fa', [AuthController::class, 'verifyTwoFactor']);
    $app->get('/logout', [AuthController::class, 'logout']);

    $app->group('/wizard', function (RouteCollectorProxy $group) {
        $group->get('', [WizardController::class, 'index']);
        $group->post('/selection', [WizardController::class, 'selection']);
        $group->get('/step1', [WizardController::class, 'step1']);
        $group->post('/step1', [WizardController::class, 'step1Post']);
        $group->get('/step2', [WizardController::class, 'step2']);
        $group->post('/step2', [WizardController::class, 'step2Post']);
        $group->get('/step3', [WizardController::class, 'step3']);
        $group->post('/step3', [WizardController::class, 'step3Post']);
        $group->get('/finish', [WizardController::class, 'finish']);
        $group->post('/process', [WizardController::class, 'process']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/ucp', function (RouteCollectorProxy $group) {
        $group->get('', [UCPController::class, 'index']);
        $group->get('/cdr', [UCPController::class, 'cdr']);
        $group->get('/voicemail', [UCPController::class, 'voicemail']);
        $group->get('/settings', [UCPController::class, 'settings']);
    })->add($container->get(AuthMiddleware::class)->withRole('user'));

    $app->get('/dashboard', [DashboardController::class, 'index'])
        ->setName('dashboard')
        ->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/recordings', function (RouteCollectorProxy $group) {
        $group->get('', [RecordingController::class, 'index'])->setName('recordings');
        $group->get('/download/{filename}', [RecordingController::class, 'download']);
        $group->get('/stream/{filename}', [RecordingController::class, 'stream']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/fax', function (RouteCollectorProxy $group) {
        $group->get('', [FaxController::class, 'index'])->setName('fax');
        $group->post('', [FaxController::class, 'store']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/webhooks', function (RouteCollectorProxy $group) {
        $group->get('', [WebhookController::class, 'index'])->setName('webhooks');
        $group->post('', [WebhookController::class, 'store']);
        $group->post('/delete/{id}', [WebhookController::class, 'delete']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/extensions', function (RouteCollectorProxy $group) {
        $group->get('', [ExtensionController::class, 'index'])->setName('extensions');
        $group->get('/create', [ExtensionController::class, 'create'])->setName('extensions.create');
        $group->post('/create', [ExtensionController::class, 'store']);
        $group->get('/edit/{number}', [ExtensionController::class, 'edit'])->setName('extensions.edit');
        $group->post('/edit/{number}', [ExtensionController::class, 'update']);
        $group->get('/delete/{number}', [ExtensionController::class, 'delete']);
        $group->get('/export', [ExtensionController::class, 'export']);
        $group->post('/import', [ExtensionController::class, 'import']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/trunks', function (RouteCollectorProxy $group) {
        $group->get('', [TrunkController::class, 'index'])->setName('trunks');
        $group->get('/create', [TrunkController::class, 'create'])->setName('trunks.create');
        $group->post('/create', [TrunkController::class, 'store']);
        $group->get('/edit/{name}', [TrunkController::class, 'edit'])->setName('trunks.edit');
        $group->post('/edit/{name}', [TrunkController::class, 'update']);
        $group->get('/delete/{name}', [TrunkController::class, 'delete']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/inbound', function (RouteCollectorProxy $group) {
        $group->get('', [RouteController::class, 'indexInbound']);
        $group->get('/create', [RouteController::class, 'createInbound']);
        $group->post('/create', [RouteController::class, 'storeInbound']);
        $group->get('/export', [RouteController::class, 'exportInbound']);
        $group->post('/import', [RouteController::class, 'importInbound']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/outbound', function (RouteCollectorProxy $group) {
        $group->get('', [RouteController::class, 'indexOutbound']);
        $group->get('/create', [RouteController::class, 'createOutbound']);
        $group->post('/create', [RouteController::class, 'storeOutbound']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/voicemail', function (RouteCollectorProxy $group) {
        $group->get('', [VoicemailController::class, 'index']);
        $group->get('/create', [VoicemailController::class, 'create']);
        $group->post('/create', [VoicemailController::class, 'store']);
        $group->get('/edit/{mailbox}', [VoicemailController::class, 'edit']);
        $group->post('/edit/{mailbox}', [VoicemailController::class, 'update']);
        $group->get('/delete/{mailbox}', [VoicemailController::class, 'delete']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/ivrs', function (RouteCollectorProxy $group) {
        $group->get('', [IVRController::class, 'index']);
        $group->get('/create', [IVRController::class, 'create']);
        $group->get('/edit/{id}', [IVRController::class, 'edit']);
        $group->post('/store', [IVRController::class, 'store']);
        $group->get('/delete/{id}', [IVRController::class, 'delete']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/ring-groups', function (RouteCollectorProxy $group) {
        $group->get('', [RingGroupController::class, 'index']);
        $group->get('/create', [RingGroupController::class, 'create']);
        $group->get('/edit/{id}', [RingGroupController::class, 'edit']);
        $group->post('/store', [RingGroupController::class, 'store']);
        $group->get('/delete/{id}', [RingGroupController::class, 'delete']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/queues', function (RouteCollectorProxy $group) {
        $group->get('', [QueueController::class, 'index']);
        $group->get('/create', [QueueController::class, 'create']);
        $group->post('/create', [QueueController::class, 'store']);
        $group->get('/edit/{name}', [QueueController::class, 'edit']);
        $group->get('/delete/{name}', [QueueController::class, 'delete']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/time-groups', function (RouteCollectorProxy $group) {
        $group->get('', [TimeController::class, 'indexGroups']);
        $group->get('/create', [TimeController::class, 'createGroup']);
        $group->get('/edit/{id}', [TimeController::class, 'editGroup']);
        $group->post('/store', [TimeController::class, 'storeGroup']);
        $group->get('/delete/{id}', [TimeController::class, 'deleteGroup']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/time-conditions', function (RouteCollectorProxy $group) {
        $group->get('', [TimeController::class, 'indexConditions']);
        $group->get('/create', [TimeController::class, 'createCondition']);
        $group->get('/edit/{id}', [TimeController::class, 'editCondition']);
        $group->post('/store', [TimeController::class, 'storeCondition']);
        $group->get('/delete/{id}', [TimeController::class, 'deleteCondition']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/conferences', function (RouteCollectorProxy $group) {
        $group->get('', [ConferenceController::class, 'index']);
        $group->get('/create', [ConferenceController::class, 'create']);
        $group->post('/create', [ConferenceController::class, 'store']);
        $group->get('/edit/{name}', [ConferenceController::class, 'edit']);
        $group->get('/delete/{name}', [ConferenceController::class, 'delete']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/moh', function (RouteCollectorProxy $group) {
        $group->get('', [MoHController::class, 'index']);
        $group->get('/create', [MoHController::class, 'create']);
        $group->post('/create', [MoHController::class, 'store']);
        $group->get('/edit/{name}', [MoHController::class, 'edit']);
        $group->get('/delete/{name}', [MoHController::class, 'delete']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/pjsip-settings', function (RouteCollectorProxy $group) {
        $group->get('', [PJSIPSettingsController::class, 'index']);
        $group->get('/transport/create', [PJSIPSettingsController::class, 'createTransport']);
        $group->post('/transport/create', [PJSIPSettingsController::class, 'storeTransport']);
        $group->get('/transport/edit/{name}', [PJSIPSettingsController::class, 'editTransport']);
        $group->get('/transport/delete/{name}', [PJSIPSettingsController::class, 'deleteTransport']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/blacklist', function (RouteCollectorProxy $group) {
        $group->get('', [BlacklistController::class, 'index']);
        $group->get('/create', [BlacklistController::class, 'create']);
        $group->get('/edit/{id}', [BlacklistController::class, 'edit']);
        $group->post('/store', [BlacklistController::class, 'store']);
        $group->get('/delete/{id}', [BlacklistController::class, 'delete']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/epm', function (RouteCollectorProxy $group) {
        $group->get('', [EpmController::class, 'index']);
        $group->get('/devices/create', [EpmController::class, 'createDevice']);
        $group->post('/devices/store', [EpmController::class, 'storeDevice']);
        $group->get('/templates', [EpmController::class, 'templates']);
        $group->get('/dhcp', [EpmController::class, 'dhcpConfig']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->get('/provisioning/{mac}', [EpmController::class, 'provision']);

    $app->get('/monitoring', [MonitoringController::class, 'index'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/dialplan', function (RouteCollectorProxy $group) {
        $group->get('', [DialplanController::class, 'index']);
        $group->post('/store', [DialplanController::class, 'store']);
        $group->post('/delete', [DialplanController::class, 'delete']);
    })->add($app->getContainer()->get(AuthMiddleware::class)->withRole('admin'));

    $app->get('/api/monitoring/channels', [MonitoringApiController::class, 'channels'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'))
        ->add($container->get(RateLimitMiddleware::class)->withLimit(30, 60));
    $app->get('/api/dashboard/stats', [DashboardApiController::class, 'stats'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'))
        ->add($container->get(RateLimitMiddleware::class)->withLimit(30, 60));
    $app->get('/api/dashboard/system', [DashboardApiController::class, 'system'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'))
        ->add($container->get(RateLimitMiddleware::class)->withLimit(30, 60));
    $app->get('/api/dashboard/blocked-ips', [DashboardApiController::class, 'blockedIps'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'))
        ->add($container->get(RateLimitMiddleware::class)->withLimit(30, 60));
    $app->get('/api/dashboard/preferences', [DashboardApiController::class, 'getPreferences'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'));
    $app->post('/api/dashboard/preferences', [DashboardApiController::class, 'savePreferences'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'));
    $app->get('/api/health', [HealthApiController::class, 'status'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'))
        ->add($container->get(RateLimitMiddleware::class)->withLimit(10, 60));
    $app->post('/api/monitoring/hangup', [MonitoringApiController::class, 'hangup'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'))
        ->add($container->get(RateLimitMiddleware::class)->withLimit(10, 60));
    $app->post('/api/monitoring/transfer', [MonitoringApiController::class, 'transfer'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'))
        ->add($container->get(RateLimitMiddleware::class)->withLimit(10, 60));
    $app->post('/api/monitoring/spy', [MonitoringApiController::class, 'spy'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'))
        ->add($container->get(RateLimitMiddleware::class)->withLimit(10, 60));

    $app->get('/api/search', [SearchController::class, 'search'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'))
        ->add($container->get(RateLimitMiddleware::class)->withLimit(60, 60));

    $app->get('/cdr', [CDRController::class, 'index'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->group('/maintenance', function (RouteCollectorProxy $group) {
        $group->get('/backup', [MaintenanceController::class, 'showBackup']);
        $group->get('/audit', [MaintenanceController::class, 'showAuditLog']);
        $group->post('/backup/create', [MaintenanceController::class, 'createBackup']);
        $group->post('/backup/delete/{filename}', [MaintenanceController::class, 'deleteBackup']);
        $group->post('/backup/restore/{filename}', [MaintenanceController::class, 'restoreBackup']);
        $group->post('/firewall/add', [MaintenanceController::class, 'addFirewallRule']);
        $group->post('/firewall/delete/{num}', [MaintenanceController::class, 'deleteFirewallRule']);
        $group->post('/fail2ban/unban', [MaintenanceController::class, 'unbanIp']);
        $group->post('/update', [MaintenanceController::class, 'performUpdate']);
        $group->post('/geoip/update', [MaintenanceController::class, 'updateGeoIP']);
    })->add($container->get(AuthMiddleware::class)->withRole('admin'));

    $app->get('/config', [ConfigController::class, 'showConfig'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'));
    $app->post('/config', [ConfigController::class, 'saveConfig'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'));
    $app->post('/config/2fa/setup', [ConfigController::class, 'setupTwoFactor'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'));
    $app->post('/config/2fa/disable', [ConfigController::class, 'disableTwoFactor'])
        ->add($container->get(AuthMiddleware::class)->withRole('admin'));
};
