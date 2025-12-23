<?php

namespace Jezebel\Tests\Infrastructure;

use Jezebel\Infrastructure\Config\ConfigService;
use PHPUnit\Framework\TestCase;

class ConfigServiceTest extends TestCase
{
    private string $defaultsFile;
    private string $localFile;

    protected function setUp(): void
    {
        $this->defaultsFile = tempnam(sys_get_temp_dir(), 'defaults');
        $this->localFile = tempnam(sys_get_temp_dir(), 'local');

        file_put_contents($this->defaultsFile, "<?php return ['a' => 1, 'b' => ['c' => 2]];");
    }

    protected function tearDown(): void
    {
        if (file_exists($this->defaultsFile)) unlink($this->defaultsFile);
        if (file_exists($this->localFile)) unlink($this->localFile);
    }

    public function testLoadMergedConfig(): void
    {
        file_put_contents($this->localFile, "<?php return ['b' => ['c' => 3, 'd' => 4]];");
        
        $service = new ConfigService($this->defaultsFile, $this->localFile);
        $settings = $service->getSettings();

        $this->assertEquals(1, $settings['a']);
        $this->assertEquals(3, $settings['b']['c']);
        $this->assertEquals(4, $settings['b']['d']);
    }

    public function testSaveConfig(): void
    {
        $service = new ConfigService($this->defaultsFile, $this->localFile);
        $newSettings = ['a' => 10, 'b' => ['c' => 20]];
        
        $service->saveSettings($newSettings);
        
        $this->assertFileExists($this->localFile);
        $savedSettings = require $this->localFile;
        $this->assertEquals($newSettings, $savedSettings);
        $this->assertEquals($newSettings, $service->getSettings());
    }
}
