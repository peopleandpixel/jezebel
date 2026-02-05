<?php

namespace Jezebel\App\Controllers;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Core\Maintenance\Fail2BanService;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Core\Maintenance\SystemHealthService;
use Jezebel\Infrastructure\Renderer\TemplateRenderer;
use Jezebel\Infrastructure\Security\GeoIPService;
use PAMI\Message\Action\CoreSettingsAction;
use PAMI\Message\Action\CoreStatusAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class DashboardController
{
    private string $pjsipFile {
        get {
            if (isset($this->pjsipFile)) {
                return $this->pjsipFile;
            }
            $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
            $path = $asteriskPath . 'pjsip.conf';
            if (!file_exists($path)) {
                $path = __DIR__ . '/../../../var/asterisk_mock/pjsip.conf';
            }
            return $path;
        }
    }

    public function __construct(
        private readonly TemplateRenderer $renderer,
        private readonly AsteriskManager $ami,
        private readonly ConfigService $configService,
        private readonly AsteriskConfig $asteriskConfig,
        private readonly Fail2BanService $fail2BanService,
        private readonly GeoIPService $geoIPService,
        private readonly SystemHealthService $healthService
    ) {
    }

    public function index(Request $request, Response $response): Response
    {
        if (!($this->configService->getSettings()['app']['wizard_completed'] ?? false)) {
            return $response->withHeader('Location', '/wizard')->withStatus(302);
        }

        return $this->renderer->template($response, 'dashboard.latte', [
            'user' => $_SESSION['user']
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
        $memTotal = 0;
        $memAvailable = 0;
        if ($memInfo) {
            preg_match('/MemTotal:\s+(\d+)/', $memInfo, $matches);
            $memTotal = ($matches[1] ?? 0) * 1024; // KB to B
            preg_match('/MemAvailable:\s+(\d+)/', $memInfo, $matches);
            $memAvailable = ($matches[1] ?? 0) * 1024; // KB to B
            if ($memTotal > 0) {
                $memPercent = round((($memTotal - $memAvailable) / $memTotal) * 100, 1);
            }
        }

        // Disk usage
        $diskTotal = disk_total_space('/');
        $diskFree = disk_free_space('/');
        $diskUsed = $diskTotal - $diskFree;
        $diskPercent = $diskTotal > 0 ? round(($diskUsed / $diskTotal) * 100, 1) : 0;

        return [
            'cpu' => $cpuLoad,
            'ram' => $memPercent,
            'ram_total' => $this->formatBytes($memTotal),
            'ram_used' => $this->formatBytes($memTotal - $memAvailable),
            'disk' => $diskPercent,
            'disk_total' => $this->formatBytes($diskTotal),
            'disk_used' => $this->formatBytes($diskUsed),
            'uptime' => $this->getSystemUptime()
        ];
    }

    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision) . ' ' . $units[$pow];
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
        $activeCalls = 0;

        // Try to get real-time stats from AMI first
        try {
            if ($this->ami->connect()) {
                $statusResponse = $this->ami->sendAction(new CoreStatusAction());
                if ($statusResponse->isSuccess()) {
                    $activeCalls = (int)($statusResponse->getKey('CoreCurrentCalls') ?? 0);
                }
            }
        } catch (\Exception $e) {
            // AMI not available, fall back to config file
        }

        if (file_exists($this->pjsipFile)) {
            $this->asteriskConfig->load($this->pjsipFile);
            $sections = $this->asteriskConfig->getFullSections();

            foreach ($sections as $key => $section) {
                $data = $this->asteriskConfig->getSectionByKey($key);
                if (isset($data['type']) && $data['type'] === 'endpoint') {
                    // Check if it's an extension or trunk
                    if (is_numeric($section['_name'])) {
                        $extensions++;
                    } elseif (str_contains($section['_name'], 'trunk') || (isset($section['_templates']) && str_contains($section['_templates'], 'trunk')) || in_array($section['_name'], ['zadarma', 'dg'])) {
                        $trunks++;
                    }
                }
            }
        }

        return [
            'extensions' => $extensions,
            'trunks' => $trunks,
            'active_calls' => $activeCalls
        ];
    }
}
