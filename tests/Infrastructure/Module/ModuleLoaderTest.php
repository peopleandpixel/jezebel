<?php

namespace Jezebel\Tests\Infrastructure\Module;

use Jezebel\Infrastructure\Module\ModuleLoader;
use Jezebel\Infrastructure\Module\ModuleInterface;
use PHPUnit\Framework\TestCase;
use Slim\App;
use Psr\Container\ContainerInterface;

class ModuleLoaderTest extends TestCase
{
    private string $tempModulesPath;

    protected function setUp(): void
    {
        $this->tempModulesPath = sys_get_temp_dir() . '/jezebel_modules_' . uniqid();
        mkdir($this->tempModulesPath);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempModulesPath);
    }

    private function removeDirectory($path): void
    {
        $files = array_diff(scandir($path), ['.', '..']);
        foreach ($files as $file) {
            (is_dir("$path/$file")) ? $this->removeDirectory("$path/$file") : unlink("$path/$file");
        }
        rmdir($path);
    }

    public function testLoadModules(): void
    {
        $moduleName = 'TestModule';
        $moduleDir = $this->tempModulesPath . '/' . $moduleName;
        mkdir($moduleDir);

        $moduleContent = <<<PHP
<?php
use Jezebel\Infrastructure\Module\ModuleInterface;
use Slim\App;
use Psr\Container\ContainerInterface;

return new class implements ModuleInterface {
    public function getName(): string { return 'TestModule'; }
    public function getDefinitions(): array { return ['test_service' => 'ok']; }
    public function registerRoutes(App \$app): void {}
    public function boot(ContainerInterface \$container): void {}
};
PHP;
        file_put_contents($moduleDir . '/module.php', $moduleContent);

        $loader = new ModuleLoader($this->tempModulesPath);
        $loader->load();

        $modules = $loader->getModules();
        $this->assertCount(1, $modules);
        $this->assertEquals('TestModule', $modules[0]->getName());
        $this->assertEquals(['test_service' => 'ok'], $loader->getDefinitions());
    }
}
