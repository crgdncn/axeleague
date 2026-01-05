<?php

declare(strict_types=1);

use Migrations\BaseMigration;

class AddPlayerAxeNames extends BaseMigration
{
    /**
     * Up Method.
     *
     * @return void
     */
    public function up(): void
    {
        // Create player_axe_names table
        $this->table('player_axe_names')
            ->addColumn('user_id', 'integer', ['null' => false])
            ->addColumn('axe_name', 'string', ['limit' => 100, 'null' => false])
            ->addColumn('league_id', 'integer', ['null' => true])
            ->addColumn('tournament_id', 'integer', ['null' => true])
            ->addColumn('is_current', 'boolean', ['default' => true])
            ->addColumn('is_locked', 'boolean', ['default' => false])
            ->addColumn('locked_at', 'timestamp', ['null' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('league_id', 'leagues', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('tournament_id', 'tournaments', 'id', ['delete' => 'CASCADE'])
            ->addIndex(['user_id'])
            ->addIndex(['league_id'])
            ->addIndex(['tournament_id'])
            ->create();

        // Add constraints
        $this->execute("
            ALTER TABLE player_axe_names ADD CONSTRAINT valid_context CHECK (
                (league_id IS NULL AND tournament_id IS NULL) OR
                (league_id IS NOT NULL AND tournament_id IS NULL) OR
                (league_id IS NULL AND tournament_id IS NOT NULL)
            )
        ");

        $this->execute("
            CREATE UNIQUE INDEX unique_current_per_user
            ON player_axe_names(user_id)
            WHERE (is_current = true AND league_id IS NULL AND tournament_id IS NULL)
        ");

        $this->execute("
            CREATE UNIQUE INDEX unique_league_snapshot
            ON player_axe_names(user_id, league_id)
            WHERE (league_id IS NOT NULL)
        ");

        $this->execute("
            CREATE UNIQUE INDEX unique_tournament_snapshot
            ON player_axe_names(user_id, tournament_id)
            WHERE (tournament_id IS NOT NULL)
        ");

        // Add trigger for modified timestamp
        $this->execute("
            CREATE TRIGGER update_player_axe_names_modified
            BEFORE UPDATE ON player_axe_names
            FOR EACH ROW
            EXECUTE FUNCTION update_modified_column()
        ");
    }

    /**
     * Down Method.
     *
     * @return void
     */
    public function down(): void
    {
        $this->execute('DROP TRIGGER IF EXISTS update_player_axe_names_modified ON player_axe_names');

        if ($this->hasTable('player_axe_names')) {
            $this->table('player_axe_names')->drop()->save();
        }
    }
}
