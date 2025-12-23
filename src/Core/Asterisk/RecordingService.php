<?php

namespace Jezebel\Core\Asterisk;

use Jezebel\Infrastructure\Config\ConfigService;

class RecordingService
{
    private string $recordingPath;

    public function __construct(private ConfigService $configService)
    {
        $this->recordingPath = $this->configService->getSettings()['asterisk']['recording_path'] ?? '/var/spool/asterisk/monitor/';
        
        // Mock for dev
        if (!is_dir($this->recordingPath)) {
            $mockDir = __DIR__ . '/../../../var/asterisk_mock/recordings/';
            if (!is_dir($mockDir)) {
                mkdir($mockDir, 0777, true);
                // Create a dummy recording
                file_put_contents($mockDir . 'dummy.wav', 'RIFF....WAVE');
            }
            $this->recordingPath = $mockDir;
        }
    }

    public function getRecordings(?string $search = null): array
    {
        if (!is_dir($this->recordingPath)) {
            return [];
        }

        $files = scandir($this->recordingPath);
        $recordings = [];
        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || is_dir($this->recordingPath . $file)) {
                continue;
            }

            if ($search && !str_contains($file, $search)) {
                continue;
            }

            $recordings[] = [
                'filename' => $file,
                'size' => filesize($this->recordingPath . $file),
                'mtime' => filemtime($this->recordingPath . $file),
                'path' => $this->recordingPath . $file
            ];
        }

        // Sort by mtime DESC
        usort($recordings, fn($a, $b) => $b['mtime'] <=> $a['mtime']);

        return $recordings;
    }

    public function getRecordingPath(string $filename): ?string
    {
        $path = realpath($this->recordingPath . $filename);
        if ($path && str_starts_with($path, realpath($this->recordingPath)) && file_exists($path)) {
            return $path;
        }
        return null;
    }
}
