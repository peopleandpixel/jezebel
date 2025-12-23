<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class CdrSeeder extends AbstractSeed
{
    /**
     * Run Method.
     *
     * Write your database seeder using this method.
     *
     * More information on writing seeders is available here:
     * https://book.cakephp.org/phinx/0/en/seeding.html
     */
    public function run(): void
    {
        $data = [
            [
                'calldate' => date('Y-m-d H:i:s', strtotime('-1 hour')),
                'clid' => '"John Doe" <100>',
                'src' => '100',
                'dst' => '101',
                'dcontext' => 'from-internal',
                'channel' => 'PJSIP/100-00000001',
                'dstchannel' => 'PJSIP/101-00000002',
                'lastapp' => 'Dial',
                'lastdata' => 'PJSIP/101,20',
                'duration' => 45,
                'billsec' => 30,
                'disposition' => 'ANSWERED',
                'amaflags' => 3,
                'accountcode' => '',
                'uniqueid' => '1640118000.1',
                'userfield' => ''
            ],
            [
                'calldate' => date('Y-m-d H:i:s', strtotime('-2 hours')),
                'clid' => '"Jane Smith" <200>',
                'src' => '200',
                'dst' => '100',
                'dcontext' => 'from-internal',
                'channel' => 'PJSIP/200-00000003',
                'dstchannel' => 'PJSIP/100-00000004',
                'lastapp' => 'Dial',
                'lastdata' => 'PJSIP/100,20',
                'duration' => 120,
                'billsec' => 110,
                'disposition' => 'ANSWERED',
                'amaflags' => 3,
                'accountcode' => '',
                'uniqueid' => '1640114400.2',
                'userfield' => ''
            ],
            [
                'calldate' => date('Y-m-d H:i:s', strtotime('-3 hours')),
                'clid' => '"Unknown" <5551234>',
                'src' => '5551234',
                'dst' => '100',
                'dcontext' => 'from-pstn',
                'channel' => 'PJSIP/trunk-00000005',
                'dstchannel' => 'PJSIP/100-00000006',
                'lastapp' => 'Dial',
                'lastdata' => 'PJSIP/100,20',
                'duration' => 15,
                'billsec' => 0,
                'disposition' => 'NO ANSWER',
                'amaflags' => 3,
                'accountcode' => '',
                'uniqueid' => '1640110800.3',
                'userfield' => ''
            ]
        ];

        $this->table('cdr')->insert($data)->saveData();
    }
}
