<?php

namespace Jezebel\Infrastructure\Renderer;

class ViteAssetLoader
{
    private ?array $manifest = null;

    public function __construct(
        private readonly string $manifestPath,
        private readonly bool $isProduction = true
    ) {
    }

    public function getAsset(string $entry): string
    {
        if (!$this->isProduction && $this->isViteRunning()) {
            return "http://localhost:5173/{$entry}";
        }

        if ($this->manifest === null) {
            if (!file_exists($this->manifestPath)) {
                return '';
            }
            $this->manifest = json_decode(file_get_contents($this->manifestPath), true);
        }

        return '/dist/' . ($this->manifest[$entry]['file'] ?? '');
    }

    public function getCssAssets(string $entry): array
    {
        if (!$this->isProduction && $this->isViteRunning()) {
            return [];
        }

        if ($this->manifest === null) {
            if (!file_exists($this->manifestPath)) {
                return [];
            }
            $this->manifest = json_decode(file_get_contents($this->manifestPath), true);
        }

        $assets = [];
        foreach ($this->manifest[$entry]['css'] ?? [] as $css) {
            $assets[] = '/dist/' . $css;
        }

        return $assets;
    }

    private function isViteRunning(): bool
    {
        $connection = @fsockopen('localhost', 5173, $errno, $errstr, 0.05);
        if ($connection) {
            fclose($connection);
            return true;
        }
        return false;
    }
}
