<?php

namespace Jezebel\Tests\Core\Asterisk;

use Jezebel\Core\Asterisk\AsteriskConfig;
use PHPUnit\Framework\TestCase;

class AsteriskConfigTest extends TestCase
{
    public function testParseAndGenerate(): void
    {
        $config = new AsteriskConfig();
        $content = <<<EOD
[general]
static=yes
writeprotect=no

[globals]
CONSOLE=Console/dsp
IAXVAR=test

[extensions]
exten => 100,1,Dial(PJSIP/100)
exten => 100,n,Hangup()
EOD;

        $config->parse($content);
        
        $this->assertEquals('yes', $config->getSection('general')['static']);
        $this->assertEquals('test', $config->getSection('globals')['IAXVAR']);
        
        $generated = $config->generate();
        $this->assertStringContainsString('[general]', $generated);
        $this->assertStringContainsString('static = yes', $generated);
        $this->assertStringContainsString('[extensions]', $generated);
    }

    public function testMultipleValues(): void
    {
        $config = new AsteriskConfig();
        $content = <<<EOD
[sip-defaults]
allow=ulaw
allow=alaw
allow=gsm
EOD;

        $config->parse($content);
        $section = $config->getSection('sip-defaults');
        
        $this->assertIsArray($section['allow']);
        $this->assertCount(3, $section['allow']);
        $this->assertContains('ulaw', $section['allow']);
        $this->assertContains('alaw', $section['allow']);
        $this->assertContains('gsm', $section['allow']);
    }
    public function testMultipleSameNameSections(): void
    {
        $config = new AsteriskConfig();
        $content = <<<EOD
[100]
type=endpoint
[100]
type=auth
[100]
type=aor
EOD;
        $config->parse($content);
        $sections = $config->getSections();
        $this->assertCount(3, $sections);
        $this->assertArrayHasKey('100#1', $sections);
        $this->assertArrayHasKey('100#2', $sections);
        $this->assertArrayHasKey('100#3', $sections);
    }

    public function testTemplates(): void
    {
        $config = new AsteriskConfig();
        $content = <<<EOD
[template](!)
type=endpoint
[user](template)
username=test
EOD;
        $config->parse($content);
        $full = $config->getFullSections();
        $this->assertEquals('!', $full['template#1']['_templates']);
        $this->assertEquals('template', $full['user#1']['_templates']);
        
        $generated = $config->generate();
        $this->assertStringContainsString('[template](!)', $generated);
        $this->assertStringContainsString('[user](template)', $generated);
    }
}
