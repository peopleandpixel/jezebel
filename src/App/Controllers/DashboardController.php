<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Core\Maintenance\Fail2BanService;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Infrastructure\Security\GeoIPService;
use PAMI\Message\Action\CoreStatusAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class DashboardController
{
    private string $pjsipFile;

    public function __construct(
        private TemplateRenderer $renderer,
        private AsteriskManager $ami,
        private ConfigService $configService,
        private AsteriskConfig $asteriskConfig,
        private Fail2BanService $fail2BanService,
        private GeoIPService $geoIPService
    ) {
        $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
        $this->pjsipFile = $asteriskPath . 'pjsip.conf';

        // For development/mocking if file doesn't exist
        if (!file_exists($this->pjsipFile)) {
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/';
            $this->pjsipFile = $mockDir . 'pjsip.conf';
        }
    }

    public function index(Request $request, Response $response): Response
    {
        $amiStatus = 'Disconnected';
        $asteriskUptime = 'N/A';
        $asteriskVersion = 'N/A';

        try {
            if ($this->ami->connect()) {
                $amiStatus = 'Connected';
                // Try to get CoreStatus for uptime
                try {
                    $response_ami = $this->ami->sendAction(new CoreStatusAction());
                    if ($response_ami->isSuccess()) {
                        $asteriskUptime = $response_ami->getKey('CoreUptime') ?? 'N/A';
                    }
                } catch (\Exception $e) {
                    // Ignore core status errors
                }
            }
        } catch (\Exception $e) {
            $amiStatus = 'Error: ' . $e->getMessage();
        }

        $systemStats = $this->getSystemStats();
        $blockedIps = $this->getBlockedIpsWithGeo();

        return $this->renderer->template($response, 'dashboard.latte', [
            'user' => $_SESSION['user'],
            'ami_status' => $amiStatus,
            'asterisk_uptime' => $asteriskUptime,
            'asterisk_version' => $asteriskVersion,
            'system' => $systemStats,
            'stats' => $this->getGeneralStats(),
            'blocked_ips' => $blockedIps
        ]);
    }

    private function getBlockedIpsWithGeo(): array
    {
        $jails = $this->fail2BanService->getStatus();
        $blocked = [];

        foreach ($jails as $jailName => $data) {
            foreach ($data['ips'] as $ip) {
                $geo = $this->geoIPService->lookup($ip);
                $blocked[] = [
                    'ip' => $ip,
                    'jail' => $jailName,
                    'geo' => $geo
                ];
            }
        }

        return $blocked;
    }

    private function getSystemStats(): array
    {
        $load = sys_getloadavg();
        $cpuLoad = $load[0] ?? 0;

        $memInfo = @file_get_contents('/proc/meminfo');
        $memPercent = 0;
        if ($memInfo) {
            preg_match('/MemTotal:\s+(\d+)/', $memInfo, $matches);
            $total = $matches[1] ?? 0;
            preg_match('/MemAvailable:\s+(\d+)/', $memInfo, $matches);
            $available = $matches[1] ?? 0;
            if ($total > 0) {
                $memPercent = round((($total - $available) / $total) * 100, 1);
            }
        }

        return [
            'cpu' => $cpuLoad,
            'ram' => $memPercent,
            'uptime' => $this->getSystemUptime()
        ];
    }

    private function getSystemUptime(): string
    {
        $uptime = @file_get_contents('/proc/uptime');
        if ($uptime) {
            $uptime = explode(' ', $uptime)[0];
            $days = floor($uptime / 86400);
            $hours = floor(($uptime % 86400) / 3600);
            $minutes = floor(($uptime % 3600) / 60);
            
            if ($days > 0) return "{$days}d {$hours}h";
            if ($hours > 0) return "{$hours}h {$minutes}m";
            return "{$minutes}m";
        }
        return 'N/A';
    }

    private function getGeneralStats(): array
    {
        $extensions = 0;
        $trunks = 0;

        if (file_exists($this->pjsipFile)) {
            $this->asteriskConfig->load($this->pjsipFile);
            $sections = $this->asteriskConfig->getFullSections();

            foreach ($sections as $key => $section) {
                $data = $this->asteriskConfig->getSectionByKey($key);
                if (isset($data['type']) && $data['type'] === 'endpoint') {
                    // Check if it's an extension or trunk
                    if (is_numeric($section['_name'])) {
                        $extensions++;
                    } elseif (str_contains($section['_name'], 'trunk') || (isset($section['_templates']) && str_contains($section['_templates'], 'trunk'))) {
                        $trunks++;
                    }
                }
            }
        }

        return [
            'extensions' => $extensions,
            'trunks' => $trunks,
            'active_calls' => 0 // Still placeholder, handled by real-time component
        ];
    }
}
