<?php

namespace Jezebel\Tests\Core\EPM;

use Jezebel\Core\EPM\ProvisioningEngine;
use Latte\Engine;
use PDO;
use PHPUnit\Framework\TestCase;

class ProvisioningEngineTest extends TestCase
{
    private $db;
    private $engine;
    private $provisioningEngine;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->exec("CREATE TABLE epm_brands (id INTEGER PRIMARY KEY, name TEXT)");
        $this->db->exec("CREATE TABLE epm_models (id INTEGER PRIMARY KEY, brand_id INTEGER, name TEXT)");
        $this->db->exec("CREATE TABLE epm_templates (id INTEGER PRIMARY KEY, model_id INTEGER, name TEXT, content TEXT, filename_pattern TEXT)");
        $this->db->exec("CREATE TABLE epm_devices (id INTEGER PRIMARY KEY, mac TEXT, template_id INTEGER, extension TEXT, tenant_id INTEGER)");

        $this->db->exec("INSERT INTO epm_brands (id, name) VALUES (1, 'Yealink')");
        $this->db->exec("INSERT INTO epm_models (id, brand_id, name) VALUES (1, 1, 'T46S')");
        $this->db->exec("INSERT INTO epm_templates (id, model_id, name, content, filename_pattern) VALUES (1, 1, 'Standard', 'MAC:{\$mac}, EXT:{\$extension}', '{\$mac}.cfg')");
        $this->db->exec("INSERT INTO epm_devices (mac, template_id, extension) VALUES ('001122334455', 1, '1001')");

        $this->engine = new Engine();
        $this->provisioningEngine = new ProvisioningEngine($this->engine, $this->db);
    }

    public function testProvisionReturnsRenderedTemplate(): void
    {
        $output = $this->provisioningEngine->provision('001122334455');
        $this->assertStringContainsString('MAC:001122334455', $output);
        $this->assertStringContainsString('EXT:1001', $output);
    }

    public function testProvisionReturnsNullForUnknownMac(): void
    {
        $output = $this->provisioningEngine->provision('ffffffffffff');
        $this->assertNull($output);
    }

    public function testMacNormalization(): void
    {
        $output = $this->provisioningEngine->provision('00:11:22:33:44:55');
        $this->assertStringContainsString('MAC:001122334455', $output);
        
        $output = $this->provisioningEngine->provision('00-11-22-33-44-55');
        $this->assertStringContainsString('MAC:001122334455', $output);
    }
}
