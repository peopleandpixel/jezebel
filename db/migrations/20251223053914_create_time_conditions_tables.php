<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateTimeConditionsTables extends AbstractMigration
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
        $timeGroups = $this->table('time_groups');
        $timeGroups->addColumn('name', 'string', ['limit' => 100])
            ->addColumn('description', 'text', ['null' => true])
            ->addColumn('time_definitions', 'json') // Array of {time_range, day_of_week, day_of_month, month}
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->create();

        $timeConditions = $this->table('time_conditions');
        $timeConditions->addColumn('name', 'string', ['limit' => 100])
            ->addColumn('time_group_id', 'integer')
            ->addColumn('destination_match', 'string', ['limit' => 255])
            ->addColumn('destination_no_match', 'string', ['limit' => 255])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('time_group_id', 'time_groups', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->create();
    }
}
