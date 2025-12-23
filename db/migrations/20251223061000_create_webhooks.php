<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateWebhooks extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('webhooks');
        $table->addColumn('name', 'string', ['limit' => 100])
            ->addColumn('url', 'string', ['limit' => 255])
            ->addColumn('event_type', 'string', ['limit' => 50]) // all, new_channel, hangup, etc.
            ->addColumn('is_enabled', 'boolean', ['default' => true])
            ->addColumn('tenant_id', 'integer', ['null' => true])
            ->addColumn('created_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->create();
    }
}
