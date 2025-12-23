<?php

namespace Jezebel\Infrastructure\Config;

class ConfigService
{
    private string $localConfigFile;
    private array $settings = [];

    public function __construct(string $defaultsFile, string $localConfigFile)
    {
        $this->localConfigFile = $localConfigFile;
        
        $defaults = require $defaultsFile;
        $local = [];
        if (file_exists($localConfigFile) && filesize($localConfigFile) > 0) {
            $localResult = require $localConfigFile;
            if (is_array($localResult)) {
                $local = $localResult;
            }
        }
        
        $this->settings = array_replace_recursive($defaults, $local);
    }

    public function getSettings(): array
    {
        return $this->settings;
    }

    public function saveSettings(array $newSettings): void
    {
        // We only want to save what is different from defaults or what is explicitly set
        // For simplicity in this task, we'll save the whole structure to the local file
        // which will then override defaults on next load.
        
        $content = "<?php\n\nreturn " . var_export($newSettings, true) . ";\n";
        file_put_contents($this->localConfigFile, $content);
        $this->settings = $newSettings;
    }
}
