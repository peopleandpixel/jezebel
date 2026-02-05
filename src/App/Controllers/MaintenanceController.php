<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Maintenance\BackupService;
use Jezebel\Core\Maintenance\CertificateService;
use Jezebel\Core\Maintenance\Fail2BanService;
use Jezebel\Core\Maintenance\FirewallService;
use Jezebel\Core\Maintenance\MonitoringService;
use Jezebel\Core\Maintenance\UpdateService;
use Jezebel\Core\Queue\QueueService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Infrastructure\Security\AuditLogService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class MaintenanceController
{
    public function __construct(
        private BackupService $backupService,
        private FirewallService $firewallService,
        private Fail2BanService $fail2BanService,
        private CertificateService $certificateService,
        private MonitoringService $monitoringService,
        private UpdateService $updateService,
        private QueueService $queueService,
        private TemplateRenderer $renderer,
        private AuditLogService $auditLog
    ) {
    }

    public function showBackup(Request $request, Response $response): Response
    {
        $backups = $this->backupService->listBackups();
        $rules = $this->firewallService->getRules();
        $jails = $this->fail2BanService->getStatus();
        $certs = $this->certificateService->getCertificates();
        $snmp = $this->monitoringService->getSnmpStatus();
        $updates = $this->updateService->checkForUpdates();
        
        $recentTasks = $this->queueService->getRecentTasks(5);
        
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return $this->renderer->template($response, 'maintenance/backup.latte', [
            'user' => $_SESSION['user'],
            'backups' => $backups,
            'firewall_rules' => $rules,
            'fail2ban_jails' => $jails,
            'certificates' => $certs,
            'snmp' => $snmp,
            'updates' => $updates,
            'recent_tasks' => $recentTasks,
            'flash' => $flash
        ]);
    }

    public function createBackup(Request $request, Response $response): Response
    {
        try {
            $this->queueService->addTask('backup');
            $_SESSION['flash'] = ['type' => 'info', 'message' => 'Backup task queued. Check status in the dashboard.'];
        } catch (\Exception $e) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Failed to queue backup: ' . $e->getMessage()];
        }

        return $response->withHeader('Location', '/maintenance/backup')->withStatus(302);
    }

    public function deleteBackup(Request $request, Response $response, array $args): Response
    {
        $filename = $args['filename'];
        $this->backupService->deleteBackup($filename);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Backup deleted successfully!'];

        return $response->withHeader('Location', '/maintenance/backup')->withStatus(302);
    }

    public function restoreBackup(Request $request, Response $response, array $args): Response
    {
        $filename = $args['filename'];
        try {
            $this->backupService->restoreBackup($filename);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'System restored successfully!'];
        } catch (\Exception $e) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Failed to restore backup: ' . $e->getMessage()];
        }

        return $response->withHeader('Location', '/maintenance/backup')->withStatus(302);
    }

    public function addFirewallRule(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $this->firewallService->addRule(
            $data['target'],
            $data['protocol'],
            $data['source'],
            $data['port'] ?? null
        );
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Firewall rule added successfully!'];

        return $response->withHeader('Location', '/maintenance/backup')->withStatus(302);
    }

    public function deleteFirewallRule(Request $request, Response $response, array $args): Response
    {
        $lineNum = (int)$args['num'];
        $this->firewallService->deleteRule($lineNum);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Firewall rule deleted successfully!'];

        return $response->withHeader('Location', '/maintenance/backup')->withStatus(302);
    }

    public function unbanIp(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody();
        $this->fail2BanService->unbanIp($data['jail'], $data['ip']);
        $_SESSION['flash'] = ['type' => 'success', 'message' => "IP {$data['ip']} unbanned from jail {$data['jail']}"];

        return $response->withHeader('Location', '/maintenance/backup')->withStatus(302);
    }
    public function performUpdate(Request $request, Response $response): Response
    {
        try {
            $this->queueService->addTask('update');
            $_SESSION['flash'] = ['type' => 'info', 'message' => 'Update task queued.'];
        } catch (\Exception $e) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Failed to queue update: ' . $e->getMessage()];
        }

        return $response->withHeader('Location', '/maintenance/backup')->withStatus(302);
    }

    public function updateGeoIP(Request $request, Response $response): Response
    {
        try {
            $this->queueService->addTask('geoip_update');
            $_SESSION['flash'] = ['type' => 'info', 'message' => 'GeoIP update task queued.'];
        } catch (\Exception $e) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Failed to queue GeoIP update: ' . $e->getMessage()];
        }

        return $response->withHeader('Location', '/maintenance/backup')->withStatus(302);
    }

    public function showAuditLog(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $page = (int)($params['page'] ?? 1);
        $limit = 50;
        $offset = ($page - 1) * $limit;

        $logs = $this->auditLog->getLogs($limit, $offset);
        $total = $this->auditLog->countLogs();
        $pages = ceil($total / $limit);

        return $this->renderer->template($response, 'maintenance/audit.latte', [
            'user' => $_SESSION['user'],
            'logs' => $logs,
            'page' => $page,
            'pages' => $pages,
            'total' => $total
        ]);
    }
}
