<?php

namespace Jezebel\App\Controllers\Api;

use Jezebel\Core\Asterisk\AsteriskConfig;
use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Core\Maintenance\Fail2BanService;
use Jezebel\Infrastructure\Config\ConfigService;
use Jezebel\Infrastructure\Security\GeoIPService;
use Jezebel\Infrastructure\Security\UserPreferenceService;
use PAMI\Message\Action\CoreSettingsAction;
use PAMI\Message\Action\CoreStatusAction;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class DashboardApiController
{
    private string $pjsipFile {
        get {
            if (isset($this->pjsipFile)) {
                return $this->pjsipFile;
            }
            $asteriskPath = $this->configService->getSettings()['asterisk']['config_path'] ?? '/etc/asterisk/';
            $path = $asteriskPath . 'pjsip.conf';
            if (!file_exists($path)) {
                $path = __DIR__ . '/../../../../var/asterisk_mock/pjsip.conf';
            }
            return $path;
        }
    }

    public function __construct(
        private readonly AsteriskManager $ami,
        private readonly ConfigService $configService,
        private readonly AsteriskConfig $asteriskConfig,
        private readonly Fail2BanService $fail2BanService,
        private readonly GeoIPService $geoIPService,
        private readonly UserPreferenceService $preferenceService
    ) {
    }

    public function getPreferences(Request $request, Response $response): Response
    {
        $userId = $_SESSION['user']['id'];
        $prefs = $this->preferenceService->getPreference($userId, 'dashboard_widgets', []);
        
        $response->getBody()->write(json_encode($prefs));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function savePreferences(Request $request, Response $response): Response
    {
        $userId = $_SESSION['user']['id'];
        $data = $request->getParsedBody();
        $widgets = $data['widgets'] ?? [];
        
        $this->preferenceService->setPreference($userId, 'dashboard_widgets', $widgets);
        
        $response->getBody()->write(json_encode(['status' => 'success']));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function stats(Request $request, Response $response): Response
    {
        $amiStatus = 'Disconnected';
        $asteriskUptime = 'N/A';
        $asteriskVersion = 'N/A';
        $activeCalls = 0;

        try {
            if ($this->ami->connect()) {
                $amiStatus = 'Connected';
                try {
                    $response_ami = $this->ami->sendAction(new CoreStatusAction());
                    if ($response_ami->isSuccess()) {
                        $asteriskUptime = $response_ami->getKey('CoreUptime') ?? 'N/A';
                        $activeCalls = (int)($response_ami->getKey('CoreCurrentCalls') ?? 0);
                    }
                } catch (\Exception $e) {
                }

                try {
                    $response_ami = $this->ami->sendAction(new CoreSettingsAction());
                    if ($response_ami->isSuccess()) {
                        $asteriskVersion = $response_ami->getKey('AsteriskVersion') ?? 'N/A';
                    }
                } catch (\Exception $e) {
                }
            }
        } catch (\Exception $e) {
            $amiStatus = 'Error: ' . $e->getMessage();
        }

        $extensions = 0;
        $trunks = 0;

        if (file_exists($this->pjsipFile)) {
            $this->asteriskConfig->load($this->pjsipFile);
            $sections = $this->asteriskConfig->getFullSections();

            foreach ($sections as $key => $section) {
                $data = $this->asteriskConfig->getSectionByKey($key);
                if (isset($data['type']) && $data['type'] === 'endpoint') {
                    if (is_numeric($section['_name'])) {
                        $extensions++;
                    } elseif (str_contains($section['_name'], 'trunk') || (isset($section['_templates']) && str_contains($section['_templates'], 'trunk')) || in_array($section['_name'], ['zadarma', 'dg'])) {
                        $trunks++;
                    }
                }
            }
        }

        $data = [
            'ami_status' => $amiStatus,
            'asterisk_uptime' => $asteriskUptime,
            'asterisk_version' => $asteriskVersion,
            'extensions' => $extensions,
            'trunks' => $trunks,
            'active_calls' => $activeCalls
        ];

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function system(Request $request, Response $response): Response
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

        $diskTotal = disk_total_space('/');
        $diskFree = disk_free_space('/');
        $diskUsed = $diskTotal - $diskFree;
        $diskPercent = $diskTotal > 0 ? round(($diskUsed / $diskTotal) * 100, 1) : 0;

        $data = [
            'cpu' => $cpuLoad,
            'ram' => $memPercent,
            'ram_total' => $this->formatBytes($memTotal),
            'ram_used' => $this->formatBytes($memTotal - $memAvailable),
            'disk' => $diskPercent,
            'disk_total' => $this->formatBytes($diskTotal),
            'disk_used' => $this->formatBytes($diskUsed),
            'uptime' => $this->getSystemUptime()
        ];

        $response->getBody()->write(json_encode($data));
        return $response->withHeader('Content-Type', 'application/json');
    }

    public function blockedIps(Request $request, Response $response): Response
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

        $response->getBody()->write(json_encode($blocked));
        return $response->withHeader('Content-Type', 'application/json');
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
            $uptimeSeconds = (float)explode(' ', $uptime)[0];
            $days = floor($uptimeSeconds / 86400);
            $hours = floor(((int)$uptimeSeconds % 86400) / 3600);
            $minutes = floor(((int)$uptimeSeconds % 3600) / 60);
            
            if ($days > 0) return "{$days}d {$hours}h";
            if ($hours > 0) return "{$hours}h {$minutes}m";
            return "{$minutes}m";
        }
        return 'N/A';
    }
}
