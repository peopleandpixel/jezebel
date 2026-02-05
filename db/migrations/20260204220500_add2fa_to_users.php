<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

final class Add2faToUsers extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table('users');
        $table->addColumn('two_factor_secret', 'string', ['null' => true, 'after' => 'password_hash'])
              ->addColumn('two_factor_enabled', 'boolean', ['default' => false, 'after' => 'two_factor_secret'])
              ->update();
    }
}
