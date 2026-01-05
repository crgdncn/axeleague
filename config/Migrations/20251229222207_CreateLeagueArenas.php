<?php

declare(strict_types=1);

use Migrations\BaseMigration;

class CreateLeagueArenas extends BaseMigration
{
    /**
     * Migrate up - create league_arenas table
     */
    public function up(): void
    {
        $table = $this->table('league_arenas');
        $table->addColumn('league_id', 'integer', [
            'default' => null,
            'limit' => 11,
            'null' => false,
        ]);
        $table->addColumn('arena_id', 'integer', [
            'default' => null,
            'limit' => 11,
            'null' => false,
        ]);
        $table->addColumn('created', 'timestamp', [
            'default' => 'CURRENT_TIMESTAMP',
            'null' => false,
        ]);
        $table->addIndex([
            'league_id',
        ], [
            'name' => 'BY_LEAGUE_ID',
        ]);
        $table->addIndex([
            'arena_id',
        ], [
            'name' => 'BY_ARENA_ID',
        ]);
        $table->addIndex([
            'league_id',
            'arena_id',
        ], [
            'name' => 'UNIQUE_LEAGUE_ARENA',
            'unique' => true,
        ]);
        $table->addForeignKey('league_id', 'leagues', 'id', [
            'delete' => 'CASCADE',
            'update' => 'NO_ACTION',
        ]);
        $table->addForeignKey('arena_id', 'arenas', 'id', [
            'delete' => 'CASCADE',
            'update' => 'NO_ACTION',
        ]);
        $table->create();
    }

    /**
     * Migrate down - drop league_arenas table
     */
    public function down(): void
    {
        if ($this->hasTable('league_arenas')) {
            $this->table('league_arenas')->drop()->save();
        }
    }
}
