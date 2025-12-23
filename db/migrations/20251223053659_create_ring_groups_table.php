<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateRingGroupsTable extends AbstractMigration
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
        $table = $this->table('ring_groups');
        $table->addColumn('name', 'string', ['limit' => 100])
            ->addColumn('extension', 'string', ['limit' => 20])
            ->addColumn('strategy', 'string', ['limit' => 50, 'default' => 'ringall'])
            ->addColumn('members', 'text') // Comma-separated list of extensions
            ->addColumn('timeout', 'integer', ['default' => 20])
            ->addColumn('description', 'text', ['null' => true])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['extension'], ['unique' => true])
            ->create();
    }
}
