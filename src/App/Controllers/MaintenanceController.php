<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Maintenance\BackupService;
use Jezebel\Core\Maintenance\CertificateService;
use Jezebel\Core\Maintenance\Fail2BanService;
use Jezebel\Core\Maintenance\FirewallService;
use Jezebel\Core\Maintenance\MonitoringService;
use Jezebel\Core\Maintenance\UpdateService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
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
        private TemplateRenderer $renderer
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
            'flash' => $flash
        ]);
    }

    public function createBackup(Request $request, Response $response): Response
    {
        try {
            $this->backupService->createBackup();
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Backup created successfully!'];
        } catch (\Exception $e) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Failed to create backup: ' . $e->getMessage()];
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
}
