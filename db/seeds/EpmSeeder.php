<?php

declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

class EpmSeeder extends AbstractSeed
{
    public function run(): void
    {
        $brands = $this->table('epm_brands');
        $brands->insert([
            ['name' => 'Yealink'],
            ['name' => 'Cisco'],
            ['name' => 'Polycom']
        ])->saveData();

        $yealinkId = $this->getAdapter()->getConnection()->query("SELECT id FROM epm_brands WHERE name = 'Yealink'")->fetch()['id'];
        $ciscoId = $this->getAdapter()->getConnection()->query("SELECT id FROM epm_brands WHERE name = 'Cisco'")->fetch()['id'];
        $polycomId = $this->getAdapter()->getConnection()->query("SELECT id FROM epm_brands WHERE name = 'Polycom'")->fetch()['id'];

        $models = $this->table('epm_models');
        $models->insert([
            ['brand_id' => $yealinkId, 'name' => 'T46S'],
            ['brand_id' => $yealinkId, 'name' => 'T23G'],
            ['brand_id' => $ciscoId, 'name' => 'SPA504G'],
            ['brand_id' => $polycomId, 'name' => 'VVX411']
        ])->saveData();

        $t46sId = $this->getAdapter()->getConnection()->query("SELECT id FROM epm_models WHERE name = 'T46S'")->fetch()['id'];

        $templates = $this->table('epm_templates');
        $templates->insert([
            [
                'model_id' => $t46sId,
                'name' => 'Standard SIP',
                'filename_pattern' => '{$mac}.cfg',
                'content' => '#!version:1.0.0.1
account.1.enable = 1
account.1.label = {$display_name}
account.1.display_name = {$display_name}
account.1.auth_name = {$extension}
account.1.user_name = {$extension}
account.1.password = secret
account.1.sip_server.1.address = {$server_ip}
'
            ]
        ])->saveData();
    }
}
