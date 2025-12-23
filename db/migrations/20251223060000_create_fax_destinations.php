<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class CreateFaxDestinations extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('fax_destinations');
        $table->addColumn('extension', 'string', ['limit' => 20])
            ->addColumn('email', 'string', ['limit' => 255])
            ->addColumn('tenant_id', 'integer', ['null' => true])
            ->addIndex(['extension'], ['unique' => true])
            ->create();
    }
}
