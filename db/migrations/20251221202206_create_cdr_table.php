<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateCdrTable extends AbstractMigration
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
        $table = $this->table('cdr');
        $table->addColumn('calldate', 'datetime')
              ->addColumn('clid', 'string', ['limit' => 80])
              ->addColumn('src', 'string', ['limit' => 80])
              ->addColumn('dst', 'string', ['limit' => 80])
              ->addColumn('dcontext', 'string', ['limit' => 80])
              ->addColumn('channel', 'string', ['limit' => 80])
              ->addColumn('dstchannel', 'string', ['limit' => 80])
              ->addColumn('lastapp', 'string', ['limit' => 80])
              ->addColumn('lastdata', 'string', ['limit' => 200])
              ->addColumn('duration', 'integer')
              ->addColumn('billsec', 'integer')
              ->addColumn('disposition', 'string', ['limit' => 45])
              ->addColumn('amaflags', 'integer')
              ->addColumn('accountcode', 'string', ['limit' => 20])
              ->addColumn('uniqueid', 'string', ['limit' => 150])
              ->addColumn('userfield', 'string', ['limit' => 255])
              ->addIndex(['calldate'])
              ->addIndex(['src'])
              ->addIndex(['dst'])
              ->addIndex(['uniqueid'])
              ->create();
    }
}
