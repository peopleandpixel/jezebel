<?php

namespace Jezebel\Core\Maintenance;

class Fail2BanService
{
    public function getStatus(): array
    {
        $jails = [];
        $output = [];
        exec('fail2ban-client status', $output, $returnVar);

        if ($returnVar === 0) {
            foreach ($output as $line) {
                if (preg_match('/Jail list:\s+(.*)$/', $line, $matches)) {
                    $jailNames = explode(',', $matches[1]);
                    foreach ($jailNames as $name) {
                        $jailName = trim($name);
                        $jails[$jailName] = $this->getJailStatus($jailName);
                    }
                }
            }
        } else {
            // Mock data for simulation
            $jails = [
                'sshd' => ['status' => 'active', 'failed' => 5, 'banned' => 2, 'ips' => ['192.168.1.10', '10.0.0.5']],
                'asterisk' => ['status' => 'active', 'failed' => 12, 'banned' => 1, 'ips' => ['1.2.3.4']]
            ];
        }

        return $jails;
    }

    private function getJailStatus(string $jail): array
    {
        $output = [];
        exec("fail2ban-client status $jail", $output);
        $status = ['status' => 'active', 'failed' => 0, 'banned' => 0, 'ips' => []];

        foreach ($output as $line) {
            if (preg_match('/Currently failed:\s+(\d+)/', $line, $matches)) {
                $status['failed'] = (int)$matches[1];
            }
            if (preg_match('/Currently banned:\s+(\d+)/', $line, $matches)) {
                $status['banned'] = (int)$matches[1];
            }
            if (preg_match('/Banned IP list:\s+(.*)$/', $line, $matches)) {
                $status['ips'] = array_filter(explode(' ', trim($matches[1])));
            }
        }

        return $status;
    }

    public function unbanIp(string $jail, string $ip): void
    {
        exec("fail2ban-client set $jail unbanip $ip");
    }
}
