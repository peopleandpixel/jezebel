<?php

namespace Jezebel\Tests\Core\Asterisk;

use Jezebel\Core\Asterisk\AsteriskAGI;
use PHPUnit\Framework\TestCase;

class AsteriskAGITest extends TestCase
{
    public function testReadRequest(): void
    {
        $input = "agi_request: test.php\nagi_channel: PJSIP/100-00000001\nagi_extension: 100\n\n";
        $in = fopen('php://memory', 'r+');
        fwrite($in, $input);
        rewind($in);

        $out = fopen('php://memory', 'w');

        $agi = new AsteriskAGI($in, $out);

        $this->assertEquals('test.php', $agi->request['agi_request']);
        $this->assertEquals('PJSIP/100-00000001', $agi->request['agi_channel']);
        $this->assertEquals('100', $agi->request['agi_extension']);
    }

    public function testFullFlow(): void
    {
        $input = "agi_request: test.php\n\n200 result=0\n200 result=1 (timeout)\n";
        $in = fopen('php://memory', 'r+');
        fwrite($in, $input);
        rewind($in);
        
        $out = fopen('php://memory', 'w');
        
        $agi = new AsteriskAGI($in, $out);
        
        $res1 = $agi->answer();
        $this->assertEquals(200, $res1['code']);
        $this->assertEquals('0', $res1['result']);
        
        $res2 = $agi->streamFile("tt-monkeys");
        $this->assertEquals(200, $res2['code']);
        $this->assertEquals('1', $res2['result']);
        $this->assertEquals('timeout', $res2['data']);
        
        rewind($out);
        $output = stream_get_contents($out);
        $this->assertStringContainsString("ANSWER\n", $output);
        $this->assertStringContainsString("STREAM FILE \"tt-monkeys\" \"\"\n", $output);
    }
}
