<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class AddTenantIdToTables extends AbstractMigration
{
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * https://book.cakephp.org/phinx/0/en/migrations.html#the-change-method
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function change(): void
    {
        $tables = ['ring_groups', 'ivrs', 'time_groups', 'time_conditions', 'blacklist', 'cdr'];
        foreach ($tables as $tableName) {
            $table = $this->table($tableName);
            if ($table->exists()) {
                $table->addColumn('tenant_id', 'integer', ['null' => true, 'after' => 'id'])
                    ->addIndex(['tenant_id'])
                    ->update();
            }
        }
    }
}
