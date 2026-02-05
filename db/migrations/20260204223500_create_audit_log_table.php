<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateAuditLogTable extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('audit_log');
        $table->addColumn('user_id', 'integer', ['null' => true])
              ->addColumn('username', 'string', ['limit' => 255, 'null' => true])
              ->addColumn('action', 'string', ['limit' => 255])
              ->addColumn('entity_type', 'string', ['limit' => 100, 'null' => true])
              ->addColumn('entity_id', 'string', ['limit' => 100, 'null' => true])
              ->addColumn('old_data', 'text', ['null' => true])
              ->addColumn('new_data', 'text', ['null' => true])
              ->addColumn('ip_address', 'string', ['limit' => 45, 'null' => true])
              ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
              ->addIndex(['user_id'])
              ->addIndex(['entity_type', 'entity_id'])
              ->addIndex(['created_at'])
              ->create();
    }
}
