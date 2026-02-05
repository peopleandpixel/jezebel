<?php

namespace Jezebel\Core\Maintenance;

use Jezebel\Infrastructure\Config\ConfigService;
use ZipArchive;

class BackupService
{
    private string $backupDir;

    public function __construct(
        private ConfigService $configService
    ) {
        $this->backupDir = __DIR__ . '/../../../var/backups';
        if (!is_dir($this->backupDir)) {
            mkdir($this->backupDir, 0755, true);
        }
    }

    public function createBackup(): string
    {
        $settings = $this->configService->getSettings();
        $timestamp = date('Ymd-His');
        $filename = "backup-$timestamp.zip";
        $filePath = $this->backupDir . '/' . $filename;

        $zip = new ZipArchive();
        if ($zip->open($filePath, ZipArchive::CREATE) !== true) {
            throw new \RuntimeException("Cannot create backup file: $filePath");
        }

        // Backup Database
        $dbPath = $settings['db']['database'];
        if (file_exists($dbPath)) {
            $zip->addFile($dbPath, 'database.sqlite');
        }

        // Backup Local Config
        $localConfig = __DIR__ . '/../../../config/local.php';
        if (file_exists($localConfig)) {
            $zip->addFile($localConfig, 'local.php');
        }

        // Backup Asterisk Config if possible
        $asteriskPath = $settings['asterisk']['config_path'] ?? '/etc/asterisk/';
        if (is_dir($asteriskPath) && is_readable($asteriskPath)) {
            $this->addDirToZip($zip, $asteriskPath, 'asterisk_conf');
        }

        // Backup Asterisk Lib if possible
        $asteriskLibPath = $settings['asterisk']['lib_path'] ?? '/var/lib/asterisk/';
        if (is_dir($asteriskLibPath) && is_readable($asteriskLibPath)) {
            $this->addDirToZip($zip, $asteriskLibPath, 'asterisk_lib');
        }

        // Backup Asterisk Share if possible
        $asteriskSharePath = $settings['asterisk']['share_path'] ?? '/usr/share/asterisk/';
        if (is_dir($asteriskSharePath) && is_readable($asteriskSharePath)) {
            $this->addDirToZip($zip, $asteriskSharePath, 'asterisk_share');
        }

        $zip->close();

        return $filename;
    }

    private function addDirToZip(ZipArchive $zip, string $path, string $zipPath): void
    {
        if (!is_dir($path) || !is_readable($path)) {
            return;
        }

        try {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($files as $name => $file) {
                if ($file->isFile()) {
                    $filePath = $file->getRealPath();
                    $relativePath = $zipPath . '/' . substr($filePath, strlen($path) + 1);
                    $zip->addFile($filePath, $relativePath);
                }
            }
        } catch (\Exception $e) {
            // Log or ignore if we can't read some files
        }
    }

    public function listBackups(): array
    {
        $backups = [];
        $files = glob($this->backupDir . '/backup-*.zip');
        foreach ($files as $file) {
            $backups[] = [
                'filename' => basename($file),
                'size' => filesize($file),
                'date' => date('Y-m-d H:i:s', filemtime($file))
            ];
        }
        usort($backups, fn($a, $b) => $b['date'] <=> $a['date']);
        return $backups;
    }

    public function deleteBackup(string $filename): void
    {
        $path = $this->backupDir . '/' . $filename;
        if (file_exists($path) && str_starts_with($filename, 'backup-') && str_ends_with($filename, '.zip')) {
            unlink($path);
        }
    }

    public function restoreBackup(string $filename): void
    {
        $path = $this->backupDir . '/' . $filename;
        if (!file_exists($path)) {
            throw new \RuntimeException("Backup file not found: $filename");
        }

        $zip = new ZipArchive();
        if ($zip->open($path) === true) {
            $tempDir = __DIR__ . '/../../../tmp/restore_' . uniqid();
            mkdir($tempDir, 0755, true);
            $zip->extractTo($tempDir);
            $zip->close();

            // Restore Database
            if (file_exists($tempDir . '/database.sqlite')) {
                $settings = $this->configService->getSettings();
                copy($tempDir . '/database.sqlite', $settings['db']['database']);
            }

            // Restore Local Config
            if (file_exists($tempDir . '/local.php')) {
                copy($tempDir . '/local.php', __DIR__ . '/../../../config/local.php');
            }

            // Restore Asterisk Directories
            $settings = $this->configService->getSettings();
            $asteriskConfigs = [
                'asterisk_conf' => $settings['asterisk']['config_path'] ?? '/etc/asterisk/',
                'asterisk_lib' => $settings['asterisk']['lib_path'] ?? '/var/lib/asterisk/',
                'asterisk_share' => $settings['asterisk']['share_path'] ?? '/usr/share/asterisk/',
            ];

            foreach ($asteriskConfigs as $zipFolder => $targetPath) {
                $sourcePath = $tempDir . '/' . $zipFolder;
                if (is_dir($sourcePath)) {
                    if (!is_dir($targetPath)) {
                        mkdir($targetPath, 0755, true);
                    }
                    $this->copyRecursive($sourcePath, $targetPath);
                }
            }

            // Clean up
            $this->recursiveRmdir($tempDir);
        } else {
            throw new \RuntimeException("Failed to open backup zip");
        }
    }

    private function recursiveRmdir($dir): void
    {
        if (is_dir($dir)) {
            $objects = scandir($dir);
            foreach ($objects as $object) {
                if ($object != "." && $object != "..") {
                    if (is_dir($dir . DIRECTORY_SEPARATOR . $object) && !is_link($dir . DIRECTORY_SEPARATOR . $object)) {
                        $this->recursiveRmdir($dir . DIRECTORY_SEPARATOR . $object);
                    } else {
                        unlink($dir . DIRECTORY_SEPARATOR . $object);
                    }
                }
            }
            rmdir($dir);
        }
    }

    private function copyRecursive(string $source, string $target): void
    {
        $dir = opendir($source);
        @mkdir($target);
        while (false !== ($file = readdir($dir))) {
            if (($file != '.') && ($file != '..')) {
                if (is_dir($source . '/' . $file)) {
                    $this->copyRecursive($source . '/' . $file, $target . '/' . $file);
                } else {
                    copy($source . '/' . $file, $target . '/' . $file);
                }
            }
        }
        closedir($dir);
    }
}
