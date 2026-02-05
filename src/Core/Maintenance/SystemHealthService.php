<?php

namespace Jezebel\Core\Maintenance;

use Jezebel\Core\Asterisk\AsteriskManager;
use Jezebel\Core\Asterisk\AsteriskARI;
use PDO;

class SystemHealthService
{
    public function __construct(
        private readonly AsteriskManager $ami,
        private readonly AsteriskARI $ari,
        private readonly PDO $pdo,
        private readonly MonitoringService $monitoringService
    ) {
    }

    public function getHealthReport(): array
    {
        return [
            'timestamp' => date('Y-m-d H:i:s'),
            'database' => $this->checkDatabase(),
            'asterisk_ami' => $this->checkAmi(),
            'asterisk_ari' => $this->checkAri(),
            'system' => $this->monitoringService->getSystemStats(),
            'disk_low' => $this->isDiskLow(),
        ];
    }

    private function checkDatabase(): array
    {
        try {
            $this->pdo->query('SELECT 1');
            return ['status' => 'OK'];
        } catch (\Exception $e) {
            return ['status' => 'ERROR', 'message' => $e->getMessage()];
        }
    }

    private function checkAmi(): array
    {
        try {
            $connected = $this->ami->connect();
            return ['status' => $connected ? 'OK' : 'ERROR'];
        } catch (\Exception $e) {
            return ['status' => 'ERROR', 'message' => $e->getMessage()];
        }
    }

    private function checkAri(): array
    {
        try {
            $this->ari->getApplications();
            return ['status' => 'OK'];
        } catch (\Exception $e) {
            return ['status' => 'ERROR', 'message' => $e->getMessage()];
        }
    }

    private function isDiskLow(float $thresholdPercent = 10.0): bool
    {
        $disk = $this->monitoringService->getSystemStats()['disk'];
        if ($disk['total'] <= 0) return false;
        
        $percentFree = ($disk['free'] / $disk['total']) * 100;
        return $percentFree < $thresholdPercent;
    }
}
