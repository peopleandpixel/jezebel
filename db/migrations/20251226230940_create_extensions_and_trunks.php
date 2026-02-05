<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateExtensionsAndTrunks extends AbstractMigration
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
        $table = $this->table('extensions');
        $table->addColumn('extension', 'string', ['limit' => 20])
              ->addColumn('name', 'string', ['limit' => 100])
              ->addColumn('password', 'string', ['limit' => 100])
              ->addColumn('context', 'string', ['limit' => 100, 'default' => 'dg'])
              ->addColumn('advanced_data', 'text', ['null' => true])
              ->addIndex(['extension'], ['unique' => true])
              ->create();

        $table = $this->table('trunks');
        $table->addColumn('name', 'string', ['limit' => 100])
              ->addColumn('host', 'string', ['limit' => 100])
              ->addColumn('username', 'string', ['limit' => 100])
              ->addColumn('password', 'string', ['limit' => 100])
              ->addColumn('advanced_data', 'text', ['null' => true])
              ->addIndex(['name'], ['unique' => true])
              ->create();
    }
}
