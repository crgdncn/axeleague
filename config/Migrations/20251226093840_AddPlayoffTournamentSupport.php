<?php

declare(strict_types=1);

use Migrations\BaseMigration;

class AddPlayoffTournamentSupport extends BaseMigration
{
    /**
     * Up Method.
     *
     * @return void
     */
    public function up(): void
    {
        // Create new ENUM types for tournaments
        $this->execute("CREATE TYPE tournament_status_enum AS ENUM ('pending', 'in_progress', 'completed', 'cancelled')");
        $this->execute("CREATE TYPE bracket_type_enum AS ENUM ('winners', 'losers')");

        // Create tournaments table
        $this->table('tournaments')
            ->addColumn('league_id', 'integer', ['null' => false])
            ->addColumn('max_participants', 'integer', ['null' => false, 'default' => 16])
            ->addColumn('actual_participants', 'integer', ['null' => false])
            ->addColumn('status', 'string', ['null' => false]) // Temporary string
            ->addColumn('starts_at', 'timestamp', ['null' => true])
            ->addColumn('completed_at', 'timestamp', ['null' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('league_id', 'leagues', 'id', ['delete' => 'CASCADE'])
            ->addIndex(['league_id'], ['unique' => true])
            ->addIndex(['status'])
            ->create();

        // Update status column to use tournament_status_enum
        $this->execute("ALTER TABLE tournaments ALTER COLUMN status TYPE tournament_status_enum USING status::tournament_status_enum");
        $this->execute("ALTER TABLE tournaments ALTER COLUMN status SET DEFAULT 'pending'::tournament_status_enum");

        // Create tournament_participants table
        $this->table('tournament_participants')
            ->addColumn('tournament_id', 'integer', ['null' => false])
            ->addColumn('user_id', 'integer', ['null' => false])
            ->addColumn('seed_position', 'integer', ['null' => false])
            ->addColumn('is_absent', 'boolean', ['default' => false])
            ->addColumn('marked_absent_by', 'integer', ['null' => true])
            ->addColumn('marked_absent_at', 'timestamp', ['null' => true])
            ->addColumn('final_placement', 'integer', ['null' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('tournament_id', 'tournaments', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('marked_absent_by', 'users', 'id', ['delete' => 'SET_NULL'])
            ->addIndex(['tournament_id'])
            ->addIndex(['user_id'])
            ->addIndex(['tournament_id', 'user_id'], ['unique' => true])
            ->addIndex(['tournament_id', 'seed_position'], ['unique' => true])
            ->create();

        // Create tournament_brackets table
        $this->table('tournament_brackets')
            ->addColumn('tournament_id', 'integer', ['null' => false])
            ->addColumn('bracket_type', 'string', ['null' => false]) // Temporary string
            ->addColumn('round_number', 'integer', ['null' => false])
            ->addColumn('match_number', 'integer', ['null' => false])
            ->addColumn('match_id', 'integer', ['null' => true])
            ->addColumn('participant1_id', 'integer', ['null' => true])
            ->addColumn('participant2_id', 'integer', ['null' => true])
            ->addColumn('winner_id', 'integer', ['null' => true])
            ->addColumn('loser_id', 'integer', ['null' => true])
            ->addColumn('is_bye', 'boolean', ['default' => false])
            ->addColumn('feeds_to_bracket_id', 'integer', ['null' => true])
            ->addColumn('loser_feeds_to_bracket_id', 'integer', ['null' => true])
            ->addColumn('is_complete', 'boolean', ['default' => false])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('tournament_id', 'tournaments', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('match_id', 'matches', 'id', ['delete' => 'SET_NULL'])
            ->addForeignKey('participant1_id', 'tournament_participants', 'id', ['delete' => 'SET_NULL'])
            ->addForeignKey('participant2_id', 'tournament_participants', 'id', ['delete' => 'SET_NULL'])
            ->addForeignKey('winner_id', 'tournament_participants', 'id', ['delete' => 'SET_NULL'])
            ->addForeignKey('loser_id', 'tournament_participants', 'id', ['delete' => 'SET_NULL'])
            ->addForeignKey('feeds_to_bracket_id', 'tournament_brackets', 'id', ['delete' => 'SET_NULL'])
            ->addForeignKey('loser_feeds_to_bracket_id', 'tournament_brackets', 'id', ['delete' => 'SET_NULL'])
            ->addIndex(['tournament_id'])
            ->addIndex(['match_id'])
            ->addIndex(['tournament_id', 'bracket_type', 'round_number', 'match_number'], [
                'unique' => true,
                'name' => 'tournament_bracket_unique_idx',
            ])
            ->create();

        // Update bracket_type column to use bracket_type_enum
        $this->execute("ALTER TABLE tournament_brackets ALTER COLUMN bracket_type TYPE bracket_type_enum USING bracket_type::bracket_type_enum");

        // Add tournament support columns to matches table
        $table = $this->table('matches');
        $table
            ->addColumn('tournament_bracket_id', 'integer', ['null' => true, 'after' => 'week_id'])
            ->addColumn('is_tournament_match', 'boolean', ['default' => false, 'after' => 'tournament_bracket_id'])
            ->addColumn('requires_tiebreak', 'boolean', ['default' => false, 'after' => 'is_tournament_match'])
            ->addForeignKey('tournament_bracket_id', 'tournament_brackets', 'id', ['delete' => 'SET_NULL'])
            ->addIndex(['tournament_bracket_id'])
            ->addIndex(['is_tournament_match'])
            ->update();

        // Add playoff configuration columns to leagues table
        $table = $this->table('leagues');
        $table
            ->addColumn('has_playoffs', 'boolean', ['default' => false, 'after' => 'schedule_generated'])
            ->addColumn('playoff_participants', 'integer', ['default' => 16, 'after' => 'has_playoffs'])
            ->addColumn('playoff_week_id', 'integer', ['null' => true, 'after' => 'playoff_participants'])
            ->addForeignKey('playoff_week_id', 'weeks', 'id', ['delete' => 'SET_NULL'])
            ->addIndex(['has_playoffs'])
            ->update();

        // Add trigger to update modified timestamp for new tables
        $this->execute('
            CREATE OR REPLACE FUNCTION update_modified_column()
            RETURNS TRIGGER AS $$
            BEGIN
                NEW.modified = CURRENT_TIMESTAMP;
                RETURN NEW;
            END;
            $$ language \'plpgsql\';
        ');

        $this->execute('
            CREATE TRIGGER update_tournaments_modified
            BEFORE UPDATE ON tournaments
            FOR EACH ROW
            EXECUTE FUNCTION update_modified_column();
        ');

        $this->execute('
            CREATE TRIGGER update_tournament_participants_modified
            BEFORE UPDATE ON tournament_participants
            FOR EACH ROW
            EXECUTE FUNCTION update_modified_column();
        ');

        $this->execute('
            CREATE TRIGGER update_tournament_brackets_modified
            BEFORE UPDATE ON tournament_brackets
            FOR EACH ROW
            EXECUTE FUNCTION update_modified_column();
        ');
    }

    /**
     * Down Method.
     *
     * @return void
     */
    public function down(): void
    {
        // Drop triggers first
        $this->execute('DROP TRIGGER IF EXISTS update_tournament_brackets_modified ON tournament_brackets');
        $this->execute('DROP TRIGGER IF EXISTS update_tournament_participants_modified ON tournament_participants');
        $this->execute('DROP TRIGGER IF EXISTS update_tournaments_modified ON tournaments');

        // Remove playoff configuration from leagues
        $table = $this->table('leagues');
        $table->removeColumn('playoff_week_id')
            ->removeColumn('playoff_participants')
            ->removeColumn('has_playoffs')
            ->update();

        // Remove tournament support from matches
        $table = $this->table('matches');
        $table->removeColumn('requires_tiebreak')
            ->removeColumn('is_tournament_match')
            ->removeColumn('tournament_bracket_id')
            ->update();

        // Drop tournament tables in reverse order
        if ($this->hasTable('tournament_brackets')) {
            $this->table('tournament_brackets')->drop()->save();
        }

        if ($this->hasTable('tournament_participants')) {
            $this->table('tournament_participants')->drop()->save();
        }

        if ($this->hasTable('tournaments')) {
            $this->table('tournaments')->drop()->save();
        }

        // Drop custom types
        $this->execute('DROP TYPE IF EXISTS bracket_type_enum');
        $this->execute('DROP TYPE IF EXISTS tournament_status_enum');
    }
}
