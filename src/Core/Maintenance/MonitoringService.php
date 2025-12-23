<?php

namespace Jezebel\Core\Maintenance;

class MonitoringService
{
    public function getSnmpStatus(): array
    {
        // Check if snmpd is running
        $output = [];
        exec('pgrep snmpd', $output, $returnVar);
        
        return [
            'enabled' => $returnVar === 0,
            'community' => 'public', // In a real app, this would be in config
            'version' => '2c'
        ];
    }

    public function getSystemStats(): array
    {
        return [
            'cpu_load' => sys_getloadavg(),
            'memory' => $this->getMemoryUsage(),
            'disk' => $this->getDiskUsage()
        ];
    }

    private function getMemoryUsage(): array
    {
        $free = shell_exec('free');
        $free = (string)trim($free);
        $free_arr = explode("\n", $free);
        $mem = explode(" ", $free_arr[1]);
        $mem = array_filter($mem);
        $mem = array_merge($mem);
        
        if (count($mem) < 4) return ['total' => 0, 'used' => 0, 'free' => 0];

        return [
            'total' => $mem[1],
            'used' => $mem[2],
            'free' => $mem[3]
        ];
    }

    private function getDiskUsage(): array
    {
        return [
            'total' => disk_total_space('/'),
            'free' => disk_free_space('/'),
            'used' => disk_total_space('/') - disk_free_space('/')
        ];
    }
}
