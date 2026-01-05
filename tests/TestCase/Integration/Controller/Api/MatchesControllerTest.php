<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Controller\Api;

use App\Test\Fixture\ArenasFixture;
use App\Test\Fixture\LanesFixture;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\MatchesFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\Fixture\WeeksFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

class MatchesControllerTest extends IntegrationTestCase
{
    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        UsersFixture::class,
        RulesetsFixture::class,
        LeaguesFixture::class,
        WeeksFixture::class,
        ArenasFixture::class,
        LanesFixture::class,
        MatchesFixture::class,
    ];

    public function setUp(): void
    {
        parent::setUp();

        // Configure request as JSON
        $this->configRequest([
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Charset' => 'UTF-8',
            ],
        ]);
    }

    public function testIndex(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Create a league and week for matches
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Matches',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-03-01',
            'end_date' => '2025-04-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => false,
        ]);
        $leaguesTable->save($league);

        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'scheduled_date' => '2025-03-03',
            'is_week_off' => false,
        ]);
        $weeksTable->save($week);

        // Create multiple matches
        $matchesTable = $this->fetchTable('Matches');
        $users = $usersTable->find()->limit(4)->toArray();
        for ($i = 0; $i < 30; $i++) {
            $match = $matchesTable->newEntity([
                'league_id' => $league->id,
                'week_id' => $week->id,
                'player1_id' => $users[$i % 2]->id,
                'player2_id' => $users[($i % 2) + 2]->id,
                'match_order' => $i + 1,
                'status' => 'scheduled',
            ]);
            $matchesTable->save($match);
        }

        // Act - GET request to index
        $this->get('/api/matches');

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('links', $response);
        $this->assertArrayHasKey('matches', $response['data']);
        $this->assertGreaterThanOrEqual(25, count($response['data']['matches']));

        // Verify pagination metadata
        $this->assertArrayHasKey('pagination', $response['meta']);
        $this->assertArrayHasKey('count', $response['meta']['pagination']);
        $this->assertArrayHasKey('current_page', $response['meta']['pagination']);
        $this->assertArrayHasKey('per_page', $response['meta']['pagination']);
        $this->assertArrayHasKey('page_count', $response['meta']['pagination']);
        $this->assertArrayHasKey('has_next_page', $response['meta']['pagination']);
        $this->assertArrayHasKey('has_prev_page', $response['meta']['pagination']);

        // Verify pagination links
        $this->assertArrayHasKey('self', $response['links']);
        $this->assertArrayHasKey('first', $response['links']);
        $this->assertArrayHasKey('last', $response['links']);
    }

    public function testIndexPaginationPage2(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Create a league and week
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Pagination',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-03-01',
            'end_date' => '2025-04-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => false,
        ]);
        $leaguesTable->save($league);

        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'scheduled_date' => '2025-03-03',
            'is_week_off' => false,
        ]);
        $weeksTable->save($week);

        // Create enough matches to have multiple pages
        $matchesTable = $this->fetchTable('Matches');
        $users = $usersTable->find()->limit(4)->toArray();
        for ($i = 0; $i < 30; $i++) {
            $match = $matchesTable->newEntity([
                'league_id' => $league->id,
                'week_id' => $week->id,
                'player1_id' => $users[$i % 2]->id,
                'player2_id' => $users[($i % 2) + 2]->id,
                'match_order' => $i + 1,
                'status' => 'scheduled',
            ]);
            $matchesTable->save($match);
        }

        // Act - GET request to page 2
        $this->get('/api/matches?page=2');

        // Assert
        $this->assertResponseOk();

        $response = $this->getJsonResponse();
        $this->assertEquals(2, $response['meta']['pagination']['current_page']);
        $this->assertTrue($response['meta']['pagination']['has_prev_page']);
        $this->assertNotNull($response['links']['prev']);
    }

    public function testIndexInvalidPage(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Act - GET request to invalid page
        $this->get('/api/matches?page=999');

        // Assert
        $this->assertResponseCode(404);

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('error', $response);
        $this->assertEquals('Invalid page requested', $response['error']['message']);
    }

    public function testIndexWithLeagueFilter(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Create two leagues
        $leaguesTable = $this->fetchTable('Leagues');
        $league1 = $leaguesTable->newEntity([
            'name' => 'League 1',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-03-01',
            'end_date' => '2025-04-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => false,
        ]);
        $leaguesTable->save($league1);

        $league2 = $leaguesTable->newEntity([
            'name' => 'League 2',
            'ruleset_id' => 1,
            'day_of_week' => 'Tuesday',
            'time' => '19:00:00',
            'start_date' => '2025-03-01',
            'end_date' => '2025-04-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => false,
        ]);
        $leaguesTable->save($league2);

        // Create weeks for each league
        $weeksTable = $this->fetchTable('Weeks');
        $week1 = $weeksTable->newEntity([
            'league_id' => $league1->id,
            'week_number' => 1,
            'week_date' => '2025-03-03',
        ]);
        $weeksTable->save($week1);

        $week2 = $weeksTable->newEntity([
            'league_id' => $league2->id,
            'week_number' => 1,
            'scheduled_date' => '2025-03-04',
            'is_week_off' => false,
        ]);
        $weeksTable->save($week2);

        // Create matches for both leagues
        $matchesTable = $this->fetchTable('Matches');
        $users = $usersTable->find()->limit(4)->toArray();

        // 5 matches for league 1
        for ($i = 0; $i < 5; $i++) {
            $match = $matchesTable->newEntity([
                'league_id' => $league1->id,
                'week_id' => $week1->id,
                'player1_id' => $users[0]->id,
                'player2_id' => $users[1]->id,
                'match_order' => $i + 1,
                'status' => 'scheduled',
            ]);
            $matchesTable->save($match);
        }

        // 3 matches for league 2
        for ($i = 0; $i < 3; $i++) {
            $match = $matchesTable->newEntity([
                'league_id' => $league2->id,
                'week_id' => $week2->id,
                'player1_id' => $users[2]->id,
                'player2_id' => $users[3]->id,
                'match_order' => $i + 1,
                'status' => 'scheduled',
            ]);
            $matchesTable->save($match);
        }

        // Act - GET request filtered by league 1
        $this->get("/api/matches?league_id={$league1->id}");

        // Assert
        $this->assertResponseOk();

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('matches', $response['data']);

        // Verify all matches belong to league 1
        foreach ($response['data']['matches'] as $match) {
            $this->assertEquals($league1->id, $match['league_id']);
        }
    }

    public function testIndexWithWeekFilter(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Create a league
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-03-01',
            'end_date' => '2025-04-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => false,
        ]);
        $leaguesTable->save($league);

        // Create two weeks
        $weeksTable = $this->fetchTable('Weeks');
        $week1 = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'week_date' => '2025-03-03',
        ]);
        $weeksTable->save($week1);

        $week2 = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 2,
            'scheduled_date' => '2025-03-10',
            'is_week_off' => false,
        ]);
        $weeksTable->save($week2);

        // Create matches for both weeks
        $matchesTable = $this->fetchTable('Matches');
        $users = $usersTable->find()->limit(4)->toArray();

        // 4 matches for week 1
        for ($i = 0; $i < 4; $i++) {
            $match = $matchesTable->newEntity([
                'league_id' => $league->id,
                'week_id' => $week1->id,
                'player1_id' => $users[0]->id,
                'player2_id' => $users[1]->id,
                'match_order' => $i + 1,
                'status' => 'scheduled',
            ]);
            $matchesTable->save($match);
        }

        // 6 matches for week 2
        for ($i = 0; $i < 6; $i++) {
            $match = $matchesTable->newEntity([
                'league_id' => $league->id,
                'week_id' => $week2->id,
                'player1_id' => $users[2]->id,
                'player2_id' => $users[3]->id,
                'match_order' => $i + 1,
                'status' => 'scheduled',
            ]);
            $matchesTable->save($match);
        }

        // Act - GET request filtered by week 2
        $this->get("/api/matches?week_id={$week2->id}");

        // Assert
        $this->assertResponseOk();

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('matches', $response['data']);

        // Verify all matches belong to week 2
        foreach ($response['data']['matches'] as $match) {
            $this->assertEquals($week2->id, $match['week_id']);
        }
    }

    public function testLockMatchCreatesFirstRound(): void
    {
        // Arrange - login as league runner
        $usersTable = $this->fetchTable('Users');
        $leagueRunner = $usersTable->find()->where(['role' => 'league_runner'])->first();
        $this->loginAsUser($leagueRunner);

        // Create a league and week
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Lock',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-03-01',
            'end_date' => '2025-04-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => false,
        ]);
        $leaguesTable->save($league);

        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'scheduled_date' => '2025-03-03',
            'is_week_off' => false,
        ]);
        $weeksTable->save($week);

        // Create a match
        $matchesTable = $this->fetchTable('Matches');
        $users = $usersTable->find()->limit(2)->toArray();
        $match = $matchesTable->newEntity([
            'league_id' => $league->id,
            'week_id' => $week->id,
            'player1_id' => $users[0]->id,
            'player2_id' => $users[1]->id,
            'match_order' => 1,
            'status' => 'scheduled',
        ]);
        $matchesTable->save($match);

        // Get a lane
        $lanesTable = $this->fetchTable('Lanes');
        $lane = $lanesTable->find()->where(['is_active' => true])->first();

        // Act - POST request to lock match
        $this->post("/api/matches/{$match->id}/lock", json_encode([
            'lane_id' => $lane->id,
        ]));

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('match', $response['data']);

        // Verify match is locked and in progress
        $this->assertEquals('in_progress', $response['data']['match']['status']);
        $this->assertEquals($lane->id, $response['data']['match']['locked_by_lane_id']);
        $this->assertNotNull($response['data']['match']['locked_at']);

        // Verify first round was created
        $this->assertArrayHasKey('rounds', $response['data']['match']);
        $this->assertCount(1, $response['data']['match']['rounds']);

        $firstRound = $response['data']['match']['rounds'][0];
        $this->assertEquals(1, $firstRound['round_number']);
        $this->assertEquals(0, $firstRound['player1_score']);
        $this->assertEquals(0, $firstRound['player2_score']);
        $this->assertFalse($firstRound['is_complete']);
        $this->assertFalse($firstRound['is_tiebreak']);

        // Verify round exists in database
        $roundsTable = $this->fetchTable('Rounds');
        $savedRound = $roundsTable->find()
            ->where(['match_id' => $match->id])
            ->first();

        $this->assertNotNull($savedRound);
        $this->assertEquals(1, $savedRound->round_number);
        $this->assertEquals($match->id, $savedRound->match_id);
    }

    public function testLockMatchDoesNotDuplicateRounds(): void
    {
        // Arrange - login as league runner
        $usersTable = $this->fetchTable('Users');
        $leagueRunner = $usersTable->find()->where(['role' => 'league_runner'])->first();
        $this->loginAsUser($leagueRunner);

        // Create a league and week
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Lock',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-03-01',
            'end_date' => '2025-04-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => false,
        ]);
        $leaguesTable->save($league);

        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'scheduled_date' => '2025-03-03',
            'is_week_off' => false,
        ]);
        $weeksTable->save($week);

        // Create a match
        $matchesTable = $this->fetchTable('Matches');
        $users = $usersTable->find()->limit(2)->toArray();
        $match = $matchesTable->newEntity([
            'league_id' => $league->id,
            'week_id' => $week->id,
            'player1_id' => $users[0]->id,
            'player2_id' => $users[1]->id,
            'match_order' => 1,
            'status' => 'scheduled',
        ]);
        $matchesTable->save($match);

        // Pre-create a round (simulating a previous lock or manual creation)
        $roundsTable = $this->fetchTable('Rounds');
        $existingRound = $roundsTable->newEntity([
            'match_id' => $match->id,
            'round_number' => 1,
            'player1_score' => 5,
            'player2_score' => 3,
            'is_complete' => false,
            'is_tiebreak' => false,
        ]);
        $roundsTable->save($existingRound);

        // Get a lane
        $lanesTable = $this->fetchTable('Lanes');
        $lane = $lanesTable->find()->where(['is_active' => true])->first();

        // Act - POST request to lock match (round already exists)
        $this->post("/api/matches/{$match->id}/lock", json_encode([
            'lane_id' => $lane->id,
        ]));

        // Assert
        $this->assertResponseOk();

        $response = $this->getJsonResponse();

        // Verify only one round exists
        $this->assertCount(1, $response['data']['match']['rounds']);

        // Verify it's the existing round (with scores)
        $firstRound = $response['data']['match']['rounds'][0];
        $this->assertEquals(5, $firstRound['player1_score']);
        $this->assertEquals(3, $firstRound['player2_score']);

        // Verify database only has one round
        $roundCount = $roundsTable->find()
            ->where(['match_id' => $match->id])
            ->count();

        $this->assertEquals(1, $roundCount);
    }

    public function testLockMatchRequiresLeagueRunnerRole(): void
    {
        // Arrange - login as regular player
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Create a match
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-03-01',
            'end_date' => '2025-04-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
        ]);
        $leaguesTable->save($league);

        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'scheduled_date' => '2025-03-03',
            'is_week_off' => false,
        ]);
        $weeksTable->save($week);

        $matchesTable = $this->fetchTable('Matches');
        $users = $usersTable->find()->limit(2)->toArray();
        $match = $matchesTable->newEntity([
            'league_id' => $league->id,
            'week_id' => $week->id,
            'player1_id' => $users[0]->id,
            'player2_id' => $users[1]->id,
            'match_order' => 1,
            'status' => 'scheduled',
        ]);
        $matchesTable->save($match);

        // Get a lane
        $lanesTable = $this->fetchTable('Lanes');
        $lane = $lanesTable->find()->where(['is_active' => true])->first();

        // Act - POST request to lock match as regular player
        $this->post("/api/matches/{$match->id}/lock", json_encode([
            'lane_id' => $lane->id,
        ]));

        // Assert - should be forbidden
        $this->assertResponseCode(403);
    }

    public function testResetAsLeagueRunner(): void
    {
        // Arrange - login as league runner
        $usersTable = $this->fetchTable('Users');
        $leagueRunner = $usersTable->find()->where(['role' => 'league_runner'])->first();
        $this->loginAsUser($leagueRunner);

        // Create league, week, and match
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Reset',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+4 weeks')),
            'duration' => 4,
            'is_marathon' => true,
            'cost' => 50.00,
        ]);
        $leaguesTable->save($league);

        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'scheduled_date' => date('Y-m-d'),
        ]);
        $weeksTable->save($week);

        $matchesTable = $this->fetchTable('Matches');
        $users = $usersTable->find()->limit(2)->toArray();
        $lanesTable = $this->fetchTable('Lanes');
        $lane = $lanesTable->find()->where(['is_active' => true])->first();

        $match = $matchesTable->newEntity([
            'league_id' => $league->id,
            'week_id' => $week->id,
            'player1_id' => $users[0]->id,
            'player2_id' => $users[1]->id,
            'match_order' => 1,
            'status' => 'in_progress',
            'locked_by_lane_id' => $lane->id,
            'player1_rounds_won' => 2,
            'player2_rounds_won' => 1,
        ]);
        $matchesTable->save($match);

        // Act - POST request to reset match
        $this->post("/api/matches/{$match->id}/reset", json_encode([
            'clear_rounds' => false,
        ]));

        // Assert
        $this->assertResponseOk();
        $body = json_decode((string) $this->_response->getBody(), true);
        $this->assertArrayHasKey('data', $body);
        $this->assertArrayHasKey('match', $body['data']);
        $this->assertEquals('scheduled', $body['data']['match']['status']);
        $this->assertEquals(0, $body['data']['match']['player1_rounds_won']);
        $this->assertEquals(0, $body['data']['match']['player2_rounds_won']);
        $this->assertNull($body['data']['match']['locked_by_lane_id']);
    }

    public function testResetWithClearRoundsAsAdmin(): void
    {
        // Arrange - login as admin
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();
        $this->loginAsUser($admin);

        // Create league, week, match, and rounds
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Reset with Clear',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+4 weeks')),
            'duration' => 4,
            'is_marathon' => true,
            'cost' => 50.00,
        ]);
        $leaguesTable->save($league);

        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'scheduled_date' => date('Y-m-d'),
        ]);
        $weeksTable->save($week);

        $matchesTable = $this->fetchTable('Matches');
        $users = $usersTable->find()->limit(2)->toArray();
        $match = $matchesTable->newEntity([
            'league_id' => $league->id,
            'week_id' => $week->id,
            'player1_id' => $users[0]->id,
            'player2_id' => $users[1]->id,
            'match_order' => 1,
            'status' => 'in_progress',
        ]);
        $matchesTable->save($match);

        // Create a round
        $roundsTable = $this->fetchTable('Rounds');
        $round = $roundsTable->newEntity([
            'match_id' => $match->id,
            'round_number' => 1,
            'player1_score' => 10,
            'player2_score' => 8,
            'is_complete' => false,
        ]);
        $roundsTable->save($round);

        // Act - POST request to reset with clear_rounds
        $this->post("/api/matches/{$match->id}/reset", json_encode([
            'clear_rounds' => true,
        ]));

        // Assert - match is reset
        $this->assertResponseOk();
        $body = json_decode((string) $this->_response->getBody(), true);
        $this->assertEquals('scheduled', $body['data']['match']['status']);

        // Assert - rounds are deleted
        $remainingRounds = $roundsTable->find()
            ->where(['match_id' => $match->id])
            ->count();
        $this->assertEquals(0, $remainingRounds);
    }

    public function testResetFailsForRegularPlayer(): void
    {
        // Arrange - login as regular player
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Create league, week, and match
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Reset Auth',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+4 weeks')),
            'duration' => 4,
            'is_marathon' => true,
            'cost' => 50.00,
        ]);
        $leaguesTable->save($league);

        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'scheduled_date' => date('Y-m-d'),
        ]);
        $weeksTable->save($week);

        $matchesTable = $this->fetchTable('Matches');
        $users = $usersTable->find()->limit(2)->toArray();
        $match = $matchesTable->newEntity([
            'league_id' => $league->id,
            'week_id' => $week->id,
            'player1_id' => $users[0]->id,
            'player2_id' => $users[1]->id,
            'match_order' => 1,
            'status' => 'in_progress',
        ]);
        $matchesTable->save($match);

        // Act - POST request to reset match as regular player
        $this->post("/api/matches/{$match->id}/reset", json_encode([
            'clear_rounds' => false,
        ]));

        // Assert - should be forbidden
        $this->assertResponseCode(403);
    }

    public function testIndexWithValidLeagueIdFilter(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Create a league
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Filter',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-03-01',
            'end_date' => '2025-04-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
        ]);
        $leaguesTable->save($league);

        // Act - GET request with league_id filter
        $this->get("/api/matches?league_id={$league->id}");

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');
    }

    public function testIndexWithValidWeekIdFilter(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Create a league and week
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Week Filter',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-03-01',
            'end_date' => '2025-04-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
        ]);
        $leaguesTable->save($league);

        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'scheduled_date' => '2025-03-03',
            'is_week_off' => false,
        ]);
        $weeksTable->save($week);

        // Act - GET request with week_id filter
        $this->get("/api/matches?week_id={$week->id}");

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');
    }

    public function testIndexWithInvalidLeagueId(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Act - GET request with invalid league_id
        $this->get('/api/matches?league_id=invalid');

        // Assert - should return validation error
        $this->assertResponseCode(422);
        $this->assertContentType('application/json');

        $response = json_decode((string) $this->_response->getBody(), true);
        $this->assertEquals('VALIDATION_ERROR', $response['error']['code']);
    }

    public function testIndexWithNegativeLeagueId(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Act - GET request with negative league_id
        $this->get('/api/matches?league_id=-1');

        // Assert - should return validation error
        $this->assertResponseCode(422);
        $this->assertContentType('application/json');

        $response = json_decode((string) $this->_response->getBody(), true);
        $this->assertEquals('VALIDATION_ERROR', $response['error']['code']);
    }

    public function testIndexWithInvalidWeekId(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Act - GET request with invalid week_id
        $this->get('/api/matches?week_id=invalid');

        // Assert - should return validation error
        $this->assertResponseCode(422);
        $this->assertContentType('application/json');

        $response = json_decode((string) $this->_response->getBody(), true);
        $this->assertEquals('VALIDATION_ERROR', $response['error']['code']);
    }

    public function testIndexWithZeroWeekId(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Act - GET request with zero week_id
        $this->get('/api/matches?week_id=0');

        // Assert - should return validation error
        $this->assertResponseCode(422);
        $this->assertContentType('application/json');

        $response = json_decode((string) $this->_response->getBody(), true);
        $this->assertEquals('VALIDATION_ERROR', $response['error']['code']);
    }

    public function testResetWithInvalidClearRoundsValue(): void
    {
        // Arrange - login as league runner
        $usersTable = $this->fetchTable('Users');
        $leagueRunner = $usersTable->find()->where(['role' => 'league_runner'])->first();
        $this->loginAsUser($leagueRunner);

        // Create league, week, and match
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Reset Validation',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => date('Y-m-d'),
            'end_date' => date('Y-m-d', strtotime('+4 weeks')),
            'duration' => 4,
            'is_marathon' => true,
            'cost' => 50.00,
        ]);
        $leaguesTable->save($league);

        $weeksTable = $this->fetchTable('Weeks');
        $week = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'scheduled_date' => date('Y-m-d'),
        ]);
        $weeksTable->save($week);

        $matchesTable = $this->fetchTable('Matches');
        $users = $usersTable->find()->limit(2)->toArray();
        $match = $matchesTable->newEntity([
            'league_id' => $league->id,
            'week_id' => $week->id,
            'player1_id' => $users[0]->id,
            'player2_id' => $users[1]->id,
            'match_order' => 1,
            'status' => 'in_progress',
        ]);
        $matchesTable->save($match);

        // Act - POST request with invalid clear_rounds value
        $this->post("/api/matches/{$match->id}/reset", json_encode([
            'clear_rounds' => 'invalid',
        ]));

        // Assert - should return validation error
        $this->assertResponseCode(422);
        $this->assertContentType('application/json');

        $response = json_decode((string) $this->_response->getBody(), true);
        $this->assertEquals('VALIDATION_ERROR', $response['error']['code']);
        $this->assertArrayHasKey('clear_rounds', $response['error']['details']['errors']);
    }
}
