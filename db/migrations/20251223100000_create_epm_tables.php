<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateEpmTables extends AbstractMigration
{
    public function change(): void
    {
        $this->table('epm_brands')
            ->addColumn('name', 'string')
            ->create();

        $this->table('epm_models')
            ->addColumn('brand_id', 'integer')
            ->addColumn('name', 'string')
            ->addForeignKey('brand_id', 'epm_brands', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->create();

        $this->table('epm_templates')
            ->addColumn('model_id', 'integer')
            ->addColumn('name', 'string')
            ->addColumn('content', 'text')
            ->addColumn('filename_pattern', 'string')
            ->addForeignKey('model_id', 'epm_models', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->create();

        $this->table('epm_devices')
            ->addColumn('mac', 'string', ['limit' => 12])
            ->addColumn('template_id', 'integer')
            ->addColumn('extension', 'string')
            ->addColumn('tenant_id', 'integer', ['null' => true])
            ->addIndex(['mac'], ['unique' => true])
            ->addForeignKey('template_id', 'epm_templates', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->create();
    }
}
