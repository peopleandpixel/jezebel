<?php

namespace Jezebel\Core\Maintenance;

class UpdateService
{
    public function checkForUpdates(): array
    {
        // Mocking update check
        // In reality: apt update && apt list --upgradable
        return [
            'system_updates' => 5,
            'security_updates' => 2,
            'jezebel_version' => '1.0.0',
            'latest_version' => '1.0.1',
            'update_available' => true
        ];
    }

    public function performUpdate(): void
    {
        // exec("apt-get upgrade -y");
        // exec("git pull && composer install");
    }
}
