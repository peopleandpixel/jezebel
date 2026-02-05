<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateUserPreferencesTable extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('user_preferences');
        $table->addColumn('user_id', 'integer')
              ->addColumn('pref_key', 'string', ['limit' => 50])
              ->addColumn('pref_value', 'text')
              ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
              ->addColumn('updated_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
              ->addIndex(['user_id', 'pref_key'], ['unique' => true])
              ->create();
    }
}
