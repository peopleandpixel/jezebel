<?php

namespace Jezebel\Core\Maintenance;

class UpdateService
{
    public function checkForUpdates(): array
    {
        $updates = [
            'jezebel_version' => $this->getCurrentVersion(),
            'latest_version' => $this->getCurrentVersion(),
            'update_available' => false,
            'composer_updates' => 0,
            'system_updates' => 0,
            'security_updates' => 0,
        ];

        // Check Composer updates
        $composerOutput = [];
        exec('composer show -u --format=json', $composerOutput, $returnVar);
        if ($returnVar === 0) {
            $data = json_decode(implode('', $composerOutput), true);
            if (isset($data['installed'])) {
                $updates['composer_updates'] = count($data['installed']);
                $updates['update_available'] = $updates['composer_updates'] > 0;
            }
        }

        // Check System updates (Debian/Ubuntu)
        if (str_contains(PHP_OS, 'Linux')) {
            $aptOutput = [];
            exec('apt-get -s upgrade | grep -P "^\d+ upgraded"', $aptOutput);
            if (!empty($aptOutput) && preg_match('/^(\d+) upgraded, (\d+) newly installed, (\d+) to remove and (\d+) not upgraded/', $aptOutput[0], $matches)) {
                $updates['system_updates'] = (int)$matches[1];
                $updates['update_available'] = $updates['update_available'] || ($updates['system_updates'] > 0);
            }
        }

        return $updates;
    }

    private function getCurrentVersion(): string
    {
        $composerJson = json_decode(file_get_contents(__DIR__ . '/../../../composer.json'), true);
        return $composerJson['version'] ?? '1.0.0';
    }

    public function performUpdate(): bool
    {
        if (!str_contains(PHP_OS, 'Linux')) {
            return false;
        }

        // This is dangerous to run from web, usually should be a background job
        // But for "making it real" we can implement the logic
        $commands = [
            'git pull',
            'composer install --no-interaction --optimize-autoloader'
        ];

        foreach ($commands as $command) {
            exec($command . ' 2>&1', $output, $returnVar);
            if ($returnVar !== 0) {
                return false;
            }
        }

        return true;
    }
}
