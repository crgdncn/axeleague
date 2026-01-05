<?php

declare(strict_types=1);

use Migrations\BaseMigration;

class AddMinPlayersToLeagues extends BaseMigration
{
    /**
     * Migrate up - add min_players column to leagues
     */
    public function up(): void
    {
        $table = $this->table('leagues');
        $table->addColumn('min_players', 'integer', [
            'default' => 12,
            'null' => false,
            'after' => 'cost',
        ]);
        $table->update();
    }

    /**
     * Migrate down - remove min_players column from leagues
     */
    public function down(): void
    {
        if (!$this->hasTable('leagues')) {
            return;
        }

        $table = $this->table('leagues');
        $table->removeColumn('min_players');
        $table->update();
    }
}
