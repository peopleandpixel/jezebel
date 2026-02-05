<?php

namespace Jezebel\Tests\Core\IVR;

use Jezebel\Core\IVR\IVRCompiler;
use PHPUnit\Framework\TestCase;

class IVRCompilerTest extends TestCase
{
    private IVRCompiler $compiler;

    protected function setUp(): void
    {
        $this->compiler = new IVRCompiler();
    }

    public function testCompileEmptyData(): void
    {
        $result = $this->compiler->compile([], 'test');
        $this->assertEmpty($result);
    }

    public function testCompileBasicIVR(): void
    {
        $builderData = [
            'drawflow' => [
                'Home' => [
                    'data' => [
                        '1' => [
                            'id' => 1,
                            'name' => 'start',
                            'outputs' => [
                                'output_1' => [
                                    'connections' => [
                                        ['node' => '2', 'output' => 'input_1']
                                    ]
                                ]
                            ]
                        ],
                        '2' => [
                            'id' => 2,
                            'name' => 'playback',
                            'data' => ['file' => 'welcome'],
                            'outputs' => [
                                'output_1' => [
                                    'connections' => [
                                        ['node' => '3', 'output' => 'input_1']
                                    ]
                                ]
                            ]
                        ],
                        '3' => [
                            'id' => 3,
                            'name' => 'hangup',
                            'outputs' => []
                        ]
                    ]
                ]
            ]
        ];

        $result = $this->compiler->compile($builderData, 'WelcomeIVR');
        
        $this->assertArrayHasKey('s', $result);
        $this->assertContains('Answer()', $result['s']);
        $this->assertContains('Playback(welcome)', $result['s']);
        $this->assertContains('Hangup()', $result['s']);
    }

    public function testCompileMenuIVR(): void
    {
        $builderData = [
            'drawflow' => [
                'Home' => [
                    'data' => [
                        '1' => [
                            'id' => 1,
                            'name' => 'start',
                            'outputs' => [
                                'output_1' => [
                                    'connections' => [['node' => '2', 'output' => 'input_1']]
                                ]
                            ]
                        ],
                        '2' => [
                            'id' => 2,
                            'name' => 'menu',
                            'data' => ['timeout' => 5],
                            'outputs' => [
                                'output_2' => [ // Option 1
                                    'connections' => [['node' => '3', 'output' => 'input_1']]
                                ],
                                'output_3' => [ // Option 2
                                    'connections' => [['node' => '4', 'output' => 'input_1']]
                                ]
                            ]
                        ],
                        '3' => [
                            'id' => 3,
                            'name' => 'transfer',
                            'data' => ['destination' => '101'],
                            'outputs' => []
                        ],
                        '4' => [
                            'id' => 4,
                            'name' => 'transfer',
                            'data' => ['destination' => '102'],
                            'outputs' => []
                        ]
                    ]
                ]
            ]
        ];

        $result = $this->compiler->compile($builderData, 'MenuIVR');

        $this->assertArrayHasKey('s', $result);
        $this->assertContains('WaitExten(5)', $result['s']);
        
        $this->assertArrayHasKey('1', $result);
        $this->assertContains('Goto(dg,101,1)', $result['1']);
        
        $this->assertArrayHasKey('2', $result);
        $this->assertContains('Goto(dg,102,1)', $result['2']);
    }
    public function testCompileLogicIVR(): void
    {
        $builderData = [
            'drawflow' => [
                'Home' => [
                    'data' => [
                        '1' => [
                            'id' => 1,
                            'name' => 'start',
                            'outputs' => [
                                'output_1' => [
                                    'connections' => [['node' => '2', 'output' => 'input_1']]
                                ]
                            ]
                        ],
                        '2' => [
                            'id' => 2,
                            'name' => 'logic',
                            'data' => ['condition' => '${CALLERID(num)} == 1000'],
                            'outputs' => [
                                'output_1' => [
                                    'connections' => [['node' => '3', 'output' => 'input_1']]
                                ],
                                'output_2' => [
                                    'connections' => [['node' => '4', 'output' => 'input_1']]
                                ]
                            ]
                        ],
                        '3' => [
                            'id' => 3,
                            'name' => 'playback',
                            'data' => ['file' => 'special_welcome'],
                            'outputs' => []
                        ],
                        '4' => [
                            'id' => 4,
                            'name' => 'playback',
                            'data' => ['file' => 'normal_welcome'],
                            'outputs' => []
                        ]
                    ]
                ]
            ]
        ];

        $result = $this->compiler->compile($builderData, 'LogicIVR');

        $this->assertArrayHasKey('s', $result);
        $sLogic = implode("\n", $result['s']);
        $this->assertStringContainsString('GotoIf(${CALLERID(num)} == 1000?true_2:false_2)', $sLogic);
        $this->assertStringContainsString('same => n(true_2),Playback(special_welcome)', $sLogic);
        $this->assertStringContainsString('same => n(false_2),Playback(normal_welcome)', $sLogic);
    }

    public function testCompileLogicFalseOnly(): void
    {
        $builderData = [
            'drawflow' => [
                'Home' => [
                    'data' => [
                        '1' => [
                            'id' => 1,
                            'name' => 'start',
                            'outputs' => [
                                'output_1' => [
                                    'connections' => [['node' => '2', 'output' => 'input_1']]
                                ]
                            ]
                        ],
                        '2' => [
                            'id' => 2,
                            'name' => 'logic',
                            'data' => ['condition' => '${CALLERID(num)} == 1000'],
                            'outputs' => [
                                'output_1' => [
                                    'connections' => []
                                ],
                                'output_2' => [
                                    'connections' => [['node' => '4', 'output' => 'input_1']]
                                ]
                            ]
                        ],
                        '4' => [
                            'id' => 4,
                            'name' => 'playback',
                            'data' => ['file' => 'normal_welcome'],
                            'outputs' => []
                        ]
                    ]
                ]
            ]
        ];

        $result = $this->compiler->compile($builderData, 'LogicIVR');

        $this->assertArrayHasKey('s', $result);
        $sLogic = implode("\n", $result['s']);
        $this->assertStringContainsString('ExecIf(!${CALLERID(num)} == 1000?NoOp(Condition False))', $sLogic);
        $this->assertStringContainsString('Playback(normal_welcome)', $sLogic);
    }

    public function testCompileDialAndSetVar(): void
    {
        $builderData = [
            'drawflow' => [
                'Home' => [
                    'data' => [
                        '1' => [
                            'id' => 1,
                            'name' => 'start',
                            'outputs' => [
                                'output_1' => [
                                    'connections' => [['node' => '2', 'output' => 'input_1']]
                                ]
                            ]
                        ],
                        '2' => [
                            'id' => 2,
                            'name' => 'setvar',
                            'data' => ['name' => 'MYVAR', 'value' => '123'],
                            'outputs' => [
                                'output_1' => [
                                    'connections' => [['node' => '3', 'output' => 'input_1']]
                                ]
                            ]
                        ],
                        '3' => [
                            'id' => 3,
                            'name' => 'dial',
                            'data' => ['destination' => '6001', 'timeout' => 20],
                            'outputs' => []
                        ]
                    ]
                ]
            ]
        ];

        $result = $this->compiler->compile($builderData, 'DialTest');
        $sLogic = implode("\n", $result['s']);
        
        $this->assertStringContainsString('Set(MYVAR=123)', $sLogic);
        $this->assertStringContainsString('Dial(PJSIP/6001,20)', $sLogic);
    }
}
