<?php

declare(strict_types=1);

use Migrations\BaseMigration;

class InitialSchema extends BaseMigration
{
    public function up(): void
    {
        // Custom Types for PostgreSQL
        $this->execute("CREATE TYPE day_of_week_enum AS ENUM ('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday')");
        $this->execute("CREATE TYPE registration_status_enum AS ENUM ('pending', 'approved', 'rejected')");
        $this->execute("CREATE TYPE match_status_enum AS ENUM ('scheduled', 'in_progress', 'completed', 'forfeited')");
        $this->execute("CREATE TYPE target_zone_enum AS ENUM ('miss', 'outer', 'middle', 'bullseye', 'black_red_line', 'red_blue_line', 'clutch_outer', 'clutch_inner', 'drop', 'fault')");
        $this->execute("CREATE TYPE user_role_enum AS ENUM ('admin', 'league_runner', 'player')");

        $this->table('rulesets')
            ->addColumn('name', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('description', 'text', ['null' => true])
            ->addColumn('bullseye_points', 'integer', ['null' => false])
            ->addColumn('middle_ring_points', 'integer', ['null' => false])
            ->addColumn('outer_ring_points', 'integer', ['null' => false])
            ->addColumn('clutch_outer_points', 'integer', ['null' => false])
            ->addColumn('clutch_inner_points', 'integer', ['null' => false])
            ->addColumn('allows_line_scoring', 'boolean', ['default' => false])
            ->addColumn('black_red_line_points', 'integer', ['default' => 0])
            ->addColumn('red_blue_line_points', 'integer', ['default' => 0])
            ->addColumn('is_active', 'boolean', ['default' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['name'], ['unique' => true])
            ->addIndex(['is_active'])
            ->create();

        $this->table('users')
            ->addColumn('email', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('password', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('name', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('role', 'string', ['null' => true]) // Temporary null
            ->addColumn('is_active', 'boolean', ['default' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['email'], ['unique' => true])
            ->addIndex(['role'])
            ->addIndex(['is_active'])
            ->create();

        // Update users role column to use the enum type
        $this->execute('ALTER TABLE users ALTER COLUMN role TYPE user_role_enum USING role::user_role_enum');
        $this->execute("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'player'::user_role_enum");
        $this->execute("UPDATE users SET role = 'player' WHERE role IS NULL");
        $this->execute("ALTER TABLE users ALTER COLUMN role SET NOT NULL");

        // Arenas represent physical locations that contain lanes
        $this->table('arenas')
            ->addColumn('name', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('location', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('is_active', 'boolean', ['default' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['is_active'])
            ->addIndex(['name'], ['unique' => true])
            ->create();

        // Lanes are individual throwing stations within an arena
        $this->table('lanes')
            ->addColumn('arena_id', 'integer', ['null' => false])
            ->addColumn('lane_number', 'integer', ['null' => false])
            ->addColumn('name', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('is_active', 'boolean', ['default' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('arena_id', 'arenas', 'id', ['delete' => 'CASCADE'])
            ->addIndex(['arena_id'])
            ->addIndex(['is_active'])
            ->addIndex(['arena_id', 'lane_number'], ['unique' => true])
            ->create();

        $this->table('leagues')
            ->addColumn('name', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('ruleset_id', 'integer', ['null' => false])
            ->addColumn('day_of_week', 'string', ['null' => false])
            ->addColumn('time', 'time', ['null' => false])
            ->addColumn('start_date', 'date', ['null' => false])
            ->addColumn('end_date', 'date', ['null' => false])
            ->addColumn('duration', 'integer', ['null' => false])
            ->addColumn('is_marathon', 'boolean', ['default' => false])
            ->addColumn('cost', 'decimal', ['precision' => 10, 'scale' => 2, 'null' => false])
            ->addColumn('max_players', 'integer', ['default' => 28])
            ->addColumn('enrolled_players', 'integer', ['default' => 0])
            ->addColumn('schedule_generated', 'boolean', ['default' => false])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('ruleset_id', 'rulesets', 'id')
            ->addIndex(['day_of_week', 'time'])
            ->addIndex(['start_date'])
            ->addIndex(['ruleset_id'])
            ->addIndex(['schedule_generated'])
            ->addIndex(['is_marathon'])
            ->create();

        $this->execute('ALTER TABLE leagues ALTER COLUMN day_of_week TYPE day_of_week_enum USING day_of_week::day_of_week_enum');

        $this->table('league_runners')
            ->addColumn('user_id', 'integer', ['null' => false])
            ->addColumn('league_id', 'integer', ['null' => false])
            ->addColumn('assigned_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('league_id', 'leagues', 'id', ['delete' => 'CASCADE'])
            ->addIndex(['user_id', 'league_id'], ['unique' => true])
            ->addIndex(['user_id'])
            ->addIndex(['league_id'])
            ->create();

        $this->table('scoring_devices')
            ->addColumn('device_name', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('device_token', 'string', ['limit' => 255, 'null' => false])
            ->addColumn('lane_id', 'integer', ['null' => true])
            ->addColumn('is_active', 'boolean', ['default' => true])
            ->addColumn('is_in_scoring_mode', 'boolean', ['default' => false])
            ->addColumn('authenticated_by', 'integer', ['null' => true])
            ->addColumn('authenticated_at', 'timestamp', ['null' => true])
            ->addColumn('last_used_at', 'timestamp', ['null' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('lane_id', 'lanes', 'id', ['delete' => 'SET_NULL'])
            ->addForeignKey('authenticated_by', 'users', 'id', ['delete' => 'SET_NULL'])
            ->addIndex(['device_token'], ['unique' => true])
            ->addIndex(['is_active'])
            ->addIndex(['lane_id'])
            ->addIndex(['is_in_scoring_mode'])
            ->create();

        $this->table('player_statistics')
            ->addColumn('user_id', 'integer', ['null' => false])
            ->addColumn('league_id', 'integer', ['null' => true])
            ->addColumn('total_matches', 'integer', ['default' => 0])
            ->addColumn('matches_won', 'integer', ['default' => 0])
            ->addColumn('total_rounds', 'integer', ['default' => 0])
            ->addColumn('rounds_won', 'integer', ['default' => 0])
            ->addColumn('total_throws', 'integer', ['default' => 0])
            ->addColumn('total_points', 'integer', ['default' => 0])
            ->addColumn('bullseyes', 'integer', ['default' => 0])
            ->addColumn('middle_hits', 'integer', ['default' => 0])
            ->addColumn('outer_hits', 'integer', ['default' => 0])
            ->addColumn('clutch_attempts', 'integer', ['default' => 0])
            ->addColumn('clutch_hits', 'integer', ['default' => 0])
            ->addColumn('clutch_misses', 'integer', ['default' => 0])
            ->addColumn('drops', 'integer', ['default' => 0])
            ->addColumn('faults', 'integer', ['default' => 0])
            ->addColumn('avg_score_per_throw', 'decimal', ['precision' => 10, 'scale' => 2, 'null' => true])
            ->addColumn('avg_score_per_round', 'decimal', ['precision' => 10, 'scale' => 2, 'null' => true])
            ->addColumn('avg_score_per_match', 'decimal', ['precision' => 10, 'scale' => 2, 'null' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('league_id', 'leagues', 'id', ['delete' => 'CASCADE'])
            ->addIndex(['user_id', 'league_id'], ['unique' => true])
            ->addIndex(['user_id'])
            ->addIndex(['league_id'])
            ->create();

        $this->table('registrations')
            ->addColumn('user_id', 'integer', ['null' => false])
            ->addColumn('league_id', 'integer', ['null' => false])
            ->addColumn('status', 'string', ['null' => true]) // Temporary null
            ->addColumn('amount', 'decimal', ['precision' => 10, 'scale' => 2, 'null' => false])
            ->addColumn('registration_date', 'timestamp', ['null' => false])
            ->addColumn('approved_date', 'timestamp', ['null' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('user_id', 'users', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('league_id', 'leagues', 'id', ['delete' => 'CASCADE'])
            ->addIndex(['user_id', 'league_id'], ['unique' => true])
            ->addIndex(['status'])
            ->addIndex(['user_id'])
            ->addIndex(['league_id'])
            ->create();

        // Update registrations status column to use the enum type
        $this->execute('ALTER TABLE registrations ALTER COLUMN status TYPE registration_status_enum USING status::registration_status_enum');
        $this->execute("ALTER TABLE registrations ALTER COLUMN status SET DEFAULT 'pending'::registration_status_enum");
        $this->execute("UPDATE registrations SET status = 'pending' WHERE status IS NULL");
        $this->execute("ALTER TABLE registrations ALTER COLUMN status SET NOT NULL");

        $this->table('weeks')
            ->addColumn('league_id', 'integer', ['null' => false])
            ->addColumn('week_number', 'integer', ['null' => false])
            ->addColumn('scheduled_date', 'date', ['null' => false])
            ->addColumn('is_completed', 'boolean', ['default' => false])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('league_id', 'leagues', 'id', ['delete' => 'CASCADE'])
            ->addIndex(['league_id', 'week_number'], ['unique' => true])
            ->addIndex(['league_id'])
            ->addIndex(['scheduled_date'])
            ->addIndex(['is_completed'])
            ->create();

        $this->table('day_lanes')
            ->addColumn('league_id', 'integer', ['null' => false])
            ->addColumn('week_id', 'integer', ['null' => false])
            ->addColumn('lane_id', 'integer', ['null' => false])
            ->addColumn('is_active', 'boolean', ['default' => true])
            ->addColumn('added_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('league_id', 'leagues', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('week_id', 'weeks', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('lane_id', 'lanes', 'id', ['delete' => 'CASCADE'])
            ->addIndex(['week_id', 'lane_id'], ['unique' => true])
            ->addIndex(['league_id'])
            ->addIndex(['week_id'])
            ->addIndex(['lane_id'])
            ->addIndex(['is_active'])
            ->create();

        $this->table('matches')
            ->addColumn('league_id', 'integer', ['null' => false])
            ->addColumn('week_id', 'integer', ['null' => false])
            ->addColumn('player1_id', 'integer', ['null' => false])
            ->addColumn('player2_id', 'integer', ['null' => false])
            ->addColumn('lane_id', 'integer', ['null' => true])
            ->addColumn('player1_lane', 'integer', ['null' => true])
            ->addColumn('player2_lane', 'integer', ['null' => true])
            ->addColumn('match_order', 'integer', ['default' => 1])
            ->addColumn('priority_order', 'integer', ['null' => true])
            ->addColumn('status', 'string', ['null' => true]) // Temporary null
            ->addColumn('winner_id', 'integer', ['null' => true])
            ->addColumn('player1_rounds_won', 'integer', ['default' => 0])
            ->addColumn('player2_rounds_won', 'integer', ['default' => 0])
            ->addColumn('forfeit_player_id', 'integer', ['null' => true])
            ->addColumn('locked_by_lane_id', 'integer', ['null' => true])
            ->addColumn('locked_at', 'timestamp', ['null' => true])
            ->addColumn('notes', 'text', ['null' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('league_id', 'leagues', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('week_id', 'weeks', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('player1_id', 'users', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('player2_id', 'users', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('lane_id', 'lanes', 'id', ['delete' => 'SET_NULL'])
            ->addForeignKey('winner_id', 'users', 'id', ['delete' => 'SET_NULL'])
            ->addForeignKey('forfeit_player_id', 'users', 'id', ['delete' => 'SET_NULL'])
            ->addForeignKey('locked_by_lane_id', 'lanes', 'id', ['delete' => 'SET_NULL'])
            ->addIndex(['league_id'])
            ->addIndex(['week_id'])
            ->addIndex(['player1_id'])
            ->addIndex(['player2_id'])
            ->addIndex(['status'])
            ->addIndex(['lane_id'])
            ->addIndex(['locked_by_lane_id', 'locked_at'])
            ->addIndex(['week_id', 'priority_order', 'match_order'])
            ->addIndex(['week_id', 'status'], ['name' => 'idx_matches_available', 'where' => 'locked_by_lane_id IS NULL'])
            ->create();

        // Update matches status column to use the enum type
        $this->execute('ALTER TABLE matches ALTER COLUMN status TYPE match_status_enum USING status::match_status_enum');
        $this->execute("ALTER TABLE matches ALTER COLUMN status SET DEFAULT 'scheduled'::match_status_enum");
        $this->execute("UPDATE matches SET status = 'scheduled' WHERE status IS NULL");
        $this->execute("ALTER TABLE matches ALTER COLUMN status SET NOT NULL");

        $this->table('rounds')
            ->addColumn('match_id', 'integer', ['null' => false])
            ->addColumn('round_number', 'integer', ['null' => false])
            ->addColumn('player1_score', 'integer', ['default' => 0])
            ->addColumn('player2_score', 'integer', ['default' => 0])
            ->addColumn('winner_id', 'integer', ['null' => true])
            ->addColumn('is_tiebreak', 'boolean', ['default' => false])
            ->addColumn('players_switched', 'boolean', ['default' => false])
            ->addColumn('is_complete', 'boolean', ['default' => false])
            ->addColumn('current_version', 'integer', ['default' => 1])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('match_id', 'matches', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('winner_id', 'users', 'id', ['delete' => 'SET_NULL'])
            ->addIndex(['match_id', 'round_number'], ['unique' => true])
            ->addIndex(['match_id'])
            ->addIndex(['winner_id'])
            ->addIndex(['is_complete'])
            ->create();

        $this->table('throws')
            ->addColumn('round_id', 'integer', ['null' => false])
            ->addColumn('player_id', 'integer', ['null' => false])
            ->addColumn('throw_number', 'integer', ['null' => false])
            ->addColumn('target_zone', 'string', ['null' => false])
            ->addColumn('is_clutch_attempt', 'boolean', ['default' => false])
            ->addColumn('points', 'integer', ['null' => false])
            ->addColumn('is_corrected', 'boolean', ['default' => false])
            ->addColumn('corrected_by', 'integer', ['null' => true])
            ->addColumn('corrected_at', 'timestamp', ['null' => true])
            ->addColumn('original_target_zone', 'string', ['null' => true])
            ->addColumn('original_points', 'integer', ['null' => true])
            ->addColumn('created', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('modified', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addForeignKey('round_id', 'rounds', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('player_id', 'users', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('corrected_by', 'users', 'id', ['delete' => 'SET_NULL'])
            ->addIndex(['round_id'])
            ->addIndex(['player_id'])
            ->addIndex(['round_id', 'player_id', 'throw_number'])
            ->addIndex(['is_corrected'])
            ->create();

        $this->execute('ALTER TABLE throws ALTER COLUMN target_zone TYPE target_zone_enum USING target_zone::target_zone_enum');
        $this->execute('ALTER TABLE throws ALTER COLUMN original_target_zone TYPE target_zone_enum USING original_target_zone::target_zone_enum');

        $this->table('round_versions')
            ->addColumn('round_id', 'integer', ['null' => false])
            ->addColumn('version', 'integer', ['default' => 1])
            ->addColumn('updated_at', 'timestamp', ['default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_by', 'integer', ['null' => true])
            ->addColumn('change_type', 'string', ['limit' => 50, 'null' => true])
            ->addForeignKey('round_id', 'rounds', 'id', ['delete' => 'CASCADE'])
            ->addForeignKey('updated_by', 'users', 'id', ['delete' => 'SET_NULL'])
            ->addIndex(['round_id', 'version'], ['unique' => true])
            ->addIndex(['round_id'])
            ->addIndex(['updated_at'])
            ->create();

        // Triggers and Functions
        $this->execute("
            CREATE OR REPLACE FUNCTION update_modified_column()
            RETURNS TRIGGER AS $$
            BEGIN
                NEW.modified = CURRENT_TIMESTAMP;
                RETURN NEW;
            END;
            $$ language 'plpgsql';
        ");

        $tables = ['rulesets', 'users', 'arenas', 'lanes', 'leagues', 'league_runners', 'scoring_devices', 'player_statistics', 'registrations', 'weeks', 'day_lanes', 'matches', 'rounds', 'throws', 'round_versions'];
        foreach ($tables as $table) {
            $this->execute("CREATE TRIGGER update_{$table}_modtime BEFORE UPDATE ON {$table} FOR EACH ROW EXECUTE FUNCTION update_modified_column()");
        }
    }

    public function down(): void
    {
        $this->execute('DROP TABLE IF EXISTS round_versions CASCADE');
        $this->execute('DROP TABLE IF EXISTS throws CASCADE');
        $this->execute('DROP TABLE IF EXISTS rounds CASCADE');
        $this->execute('DROP TABLE IF EXISTS matches CASCADE');
        $this->execute('DROP TABLE IF EXISTS day_lanes CASCADE');
        $this->execute('DROP TABLE IF EXISTS weeks CASCADE');
        $this->execute('DROP TABLE IF EXISTS registrations CASCADE');
        $this->execute('DROP TABLE IF EXISTS player_statistics CASCADE');
        $this->execute('DROP TABLE IF EXISTS scoring_devices CASCADE');
        $this->execute('DROP TABLE IF EXISTS league_runners CASCADE');
        $this->execute('DROP TABLE IF EXISTS leagues CASCADE');
        $this->execute('DROP TABLE IF EXISTS lanes CASCADE');
        $this->execute('DROP TABLE IF EXISTS arenas CASCADE');
        $this->execute('DROP TABLE IF EXISTS users CASCADE');
        $this->execute('DROP TABLE IF EXISTS rulesets CASCADE');

        $this->execute('DROP TYPE IF EXISTS user_role_enum CASCADE');
        $this->execute('DROP TYPE IF EXISTS target_zone_enum CASCADE');
        $this->execute('DROP TYPE IF EXISTS match_status_enum CASCADE');
        $this->execute('DROP TYPE IF EXISTS registration_status_enum CASCADE');
        $this->execute('DROP TYPE IF EXISTS day_of_week_enum CASCADE');

        $this->execute('DROP FUNCTION IF EXISTS update_modified_column CASCADE');
    }
}
