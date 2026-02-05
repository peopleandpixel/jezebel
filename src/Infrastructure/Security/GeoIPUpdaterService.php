<?php

namespace Jezebel\Infrastructure\Security;

use Psr\Log\LoggerInterface;
use RuntimeException;

class GeoIPUpdaterService
{
    private string $databasePath;
    private string $licenseKey;
    private string $updateUrl;

    public function __construct(
        array $config,
        private LoggerInterface $logger
    ) {
        $this->databasePath = $config['database_path'];
        $this->licenseKey = $config['license_key'];
        $this->updateUrl = $config['update_url'];
    }

    public function update(): bool
    {
        if (empty($this->licenseKey)) {
            $this->logger->warning("GeoIP update failed: MaxMind License Key is not configured.");
            return false;
        }

        $url = $this->updateUrl . $this->licenseKey;
        $tmpDir = __DIR__ . '/../../../tmp/geoip_update';
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $tarGzFile = $tmpDir . '/GeoLite2-City.tar.gz';
        
        $this->logger->info("Downloading GeoIP database...");
        $fp = fopen($tarGzFile, 'w+');
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_TIMEOUT, 300);
        curl_setopt($ch, CURLOPT_FILE, $fp);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);

        if ($httpCode !== 200) {
            $this->logger->error("GeoIP download failed with HTTP code: $httpCode");
            unlink($tarGzFile);
            return false;
        }

        $this->logger->info("Extracting GeoIP database...");
        try {
            $phar = new \PharData($tarGzFile);
            $phar->extractTo($tmpDir, null, true);
        } catch (\Exception $e) {
            $this->logger->error("Failed to extract GeoIP database: " . $e->getMessage());
            unlink($tarGzFile);
            return false;
        }

        // Find the .mmdb file in the extracted directory
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($tmpDir));
        $mmdbFile = null;
        foreach ($iterator as $file) {
            if ($file->getExtension() === 'mmdb') {
                $mmdbFile = $file->getPathname();
                break;
            }
        }

        if (!$mmdbFile) {
            $this->logger->error("Could not find .mmdb file in the extracted archive.");
            $this->cleanup($tmpDir);
            return false;
        }

        $destDir = dirname($this->databasePath);
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $this->logger->info("Installing new GeoIP database to {$this->databasePath}");
        if (!rename($mmdbFile, $this->databasePath)) {
            $this->logger->error("Failed to move the new GeoIP database to its destination.");
            $this->cleanup($tmpDir);
            return false;
        }

        $this->cleanup($tmpDir);
        $this->logger->info("GeoIP database updated successfully.");
        return true;
    }

    private function cleanup(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $fileinfo) {
            $todo = ($fileinfo->isDir() ? 'rmdir' : 'unlink');
            $todo($fileinfo->getRealPath());
        }

        rmdir($dir);
    }
}
