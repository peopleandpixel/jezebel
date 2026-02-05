<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateTasksTable extends AbstractMigration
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
        $table = $this->table('tasks');
        $table->addColumn('type', 'string')
              ->addColumn('payload', 'text', ['null' => true])
              ->addColumn('status', 'string', ['default' => 'pending'])
              ->addColumn('result', 'text', ['null' => true])
              ->addColumn('error', 'text', ['null' => true])
              ->addColumn('progress', 'integer', ['default' => 0])
              ->addColumn('created_at', 'datetime', ['default' => 'CURRENT_TIMESTAMP'])
              ->addColumn('started_at', 'datetime', ['null' => true])
              ->addColumn('completed_at', 'datetime', ['null' => true])
              ->create();
    }
}
