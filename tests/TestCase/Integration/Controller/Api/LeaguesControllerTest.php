<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Controller\Api;

use App\Test\Fixture\ArenasFixture;
use App\Test\Fixture\LeagueArenasFixture;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\MatchesFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\Fixture\WeeksFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;
use Cake\I18n\DateTime;

class LeaguesControllerTest extends IntegrationTestCase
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
        ArenasFixture::class,
        LeagueArenasFixture::class,
        WeeksFixture::class,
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

        // Create multiple leagues
        $leaguesTable = $this->fetchTable('Leagues');
        for ($i = 1; $i <= 5; $i++) {
            $league = $leaguesTable->newEntity([
                'name' => "Test League $i",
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
        }

        // Act - GET request to index
        $this->get('/api/leagues');

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('links', $response);
        $this->assertArrayHasKey('leagues', $response['data']);
        $this->assertGreaterThanOrEqual(5, count($response['data']['leagues']));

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

        // Create enough leagues to have multiple pages
        $leaguesTable = $this->fetchTable('Leagues');
        for ($i = 1; $i <= 30; $i++) {
            $league = $leaguesTable->newEntity([
                'name' => "Test League $i",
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
        }

        // Act - GET request to page 2
        $this->get('/api/leagues?page=2');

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
        $this->get('/api/leagues?page=999');

        // Assert
        $this->assertResponseCode(404);

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('error', $response);
        $this->assertEquals('Invalid page requested', $response['error']['message']);
    }

    public function testGenerateScheduleRoute(): void
    {
        // Arrange - get an admin user for authentication
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();

        $this->assertNotNull($admin, 'Admin user should exist in fixtures');

        // Create a fresh league without generated schedule
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League for Schedule Generation',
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

        // Associate arenas with the league (required for schedule generation)
        $leagueArenasTable = $this->fetchTable('LeagueArenas');
        $arenasTable = $this->fetchTable('Arenas');
        $arenas = $arenasTable->find()->where(['is_active' => true])->toArray();
        foreach ($arenas as $arena) {
            $leagueArena = $leagueArenasTable->newEntity([
                'league_id' => $league->id,
                'arena_id' => $arena->id,
            ]);
            $leagueArenasTable->save($leagueArena);
        }

        // Create enough approved registrations for schedule generation (minimum 12)
        $registrationsTable = $this->fetchTable('Registrations');
        $users = $usersTable->find()->limit(12)->toArray();
        $now = DateTime::now();
        foreach ($users as $user) {
            $registration = $registrationsTable->newEntity([
                'league_id' => $league->id,
                'user_id' => $user->id,
                'status' => 'approved',
                'amount' => 50.00,
                'registration_date' => $now,
                'approved_date' => $now,
            ]);
            $registrationsTable->save($registration);
        }

        // Set up authentication
        $this->loginAsUser($admin);

        // Act - make POST request to generate schedule
        $this->post("/api/leagues/{$league->id}/generate-schedule");

        // Assert - check response
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('success', $response['data']);
    }

    public function testGenerateScheduleRequiresAuth(): void
    {
        // Act - try without authentication
        $this->post('/api/leagues/1/generate-schedule');

        // Assert - should be unauthorized
        $this->assertResponseCode(401);
    }

    public function testGenerateScheduleWithInvalidId(): void
    {
        // Arrange
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();
        $this->loginAsUser($admin);

        // Act - try with non-existent league ID
        $this->post('/api/leagues/99999/generate-schedule');

        // Assert - should be 404 or 400
        $this->assertResponseError();
    }

    public function testEdit(): void
    {
        // Arrange - get an admin user
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();
        $this->loginAsUser($admin);

        // Create a league to edit
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Original League Name',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-05-01',
            'end_date' => '2025-06-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => false,
        ]);
        $leaguesTable->save($league);

        $updateData = [
            'name' => 'Updated League Name',
            'cost' => 75.00,
        ];

        // Act
        $this->put("/api/leagues/{$league->id}", json_encode($updateData));

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('league', $response['data']);
        $this->assertEquals('Updated League Name', $response['data']['league']['name']);
        $this->assertEquals(75.00, $response['data']['league']['cost']);
    }

    public function testEditRequiresAdmin(): void
    {
        // Arrange - get a regular player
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
            'start_date' => '2025-05-01',
            'end_date' => '2025-06-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
        ]);
        $leaguesTable->save($league);

        $updateData = ['name' => 'Hacked League'];

        // Act
        $this->put("/api/leagues/{$league->id}", json_encode($updateData));

        // Assert
        $this->assertResponseCode(403);
    }

    public function testEditRequiresAuth(): void
    {
        // Arrange - create a league
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->newEntity([
            'name' => 'Test League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-05-01',
            'end_date' => '2025-06-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
        ]);
        $leaguesTable->save($league);

        $updateData = ['name' => 'Updated Name'];

        // Act - try without authentication
        $this->put("/api/leagues/{$league->id}", json_encode($updateData));

        // Assert
        $this->assertResponseCode(401);
    }

    public function testEditWithInvalidId(): void
    {
        // Arrange
        $usersTable = $this->fetchTable('Users');
        $admin = $usersTable->find()->where(['role' => 'admin'])->first();
        $this->loginAsUser($admin);

        $updateData = ['name' => 'Updated Name'];

        // Act
        $this->put('/api/leagues/99999', json_encode($updateData));

        // Assert
        $this->assertResponseCode(404);
    }

    public function testIndexFilterUpcoming(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Clean up existing leagues
        $leaguesTable = $this->fetchTable('Leagues');
        $leaguesTable->deleteAll('1 = 1');

        // Create leagues with different states
        $tomorrow = DateTime::now()->modify('+1 day');
        $yesterday = DateTime::now()->modify('-1 day');
        $nextWeek = DateTime::now()->modify('+1 week');
        $nextMonth = DateTime::now()->modify('+1 month');

        // Upcoming league (not started, no schedule) - SHOULD appear
        $upcoming1 = $leaguesTable->newEntity([
            'name' => 'Upcoming League 1',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => $nextWeek,
            'end_date' => $nextMonth,
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => false,
        ]);
        $leaguesTable->save($upcoming1);

        // Upcoming league with schedule generated - SHOULD NOT appear
        $upcomingWithSchedule = $leaguesTable->newEntity([
            'name' => 'Upcoming with Schedule',
            'ruleset_id' => 1,
            'day_of_week' => 'Tuesday',
            'time' => '19:00:00',
            'start_date' => $nextWeek,
            'end_date' => $nextMonth,
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($upcomingWithSchedule);

        // Active league (started but not finished) - SHOULD NOT appear
        $active = $leaguesTable->newEntity([
            'name' => 'Active League',
            'ruleset_id' => 1,
            'day_of_week' => 'Wednesday',
            'time' => '18:00:00',
            'start_date' => $yesterday,
            'end_date' => $nextMonth,
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($active);

        // Completed league - SHOULD NOT appear
        $completed = $leaguesTable->newEntity([
            'name' => 'Completed League',
            'ruleset_id' => 1,
            'day_of_week' => 'Thursday',
            'time' => '18:00:00',
            'start_date' => DateTime::now()->modify('-2 months'),
            'end_date' => $yesterday,
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($completed);

        // Act - GET request with status=upcoming
        $this->get('/api/leagues?status=upcoming');

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('leagues', $response['data']);

        // Should only have 1 league (the upcoming one without schedule)
        $this->assertCount(1, $response['data']['leagues']);
        $this->assertEquals('Upcoming League 1', $response['data']['leagues'][0]['name']);
        $this->assertFalse($response['data']['leagues'][0]['schedule_generated']);
    }

    public function testIndexFilterActive(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Clean up existing leagues
        $leaguesTable = $this->fetchTable('Leagues');
        $leaguesTable->deleteAll('1 = 1');

        // Create leagues with different states
        $yesterday = DateTime::now()->modify('-1 day');
        $tomorrow = DateTime::now()->modify('+1 day');
        $nextWeek = DateTime::now()->modify('+1 week');
        $nextMonth = DateTime::now()->modify('+1 month');

        // Active league (started and ongoing) - SHOULD appear
        $active1 = $leaguesTable->newEntity([
            'name' => 'Active League 1',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => $yesterday,
            'end_date' => $nextMonth,
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($active1);

        // Upcoming league with schedule generated (not started but has schedule) - SHOULD appear
        $upcomingWithSchedule = $leaguesTable->newEntity([
            'name' => 'Upcoming with Schedule',
            'ruleset_id' => 1,
            'day_of_week' => 'Tuesday',
            'time' => '19:00:00',
            'start_date' => $nextWeek,
            'end_date' => $nextMonth,
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($upcomingWithSchedule);

        // Upcoming league without schedule - SHOULD NOT appear
        $upcoming = $leaguesTable->newEntity([
            'name' => 'Upcoming League',
            'ruleset_id' => 1,
            'day_of_week' => 'Wednesday',
            'time' => '18:00:00',
            'start_date' => $nextWeek,
            'end_date' => $nextMonth,
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => false,
        ]);
        $leaguesTable->save($upcoming);

        // Completed league - SHOULD NOT appear
        $completed = $leaguesTable->newEntity([
            'name' => 'Completed League',
            'ruleset_id' => 1,
            'day_of_week' => 'Thursday',
            'time' => '18:00:00',
            'start_date' => DateTime::now()->modify('-2 months'),
            'end_date' => $yesterday,
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($completed);

        // Act - GET request with status=active
        $this->get('/api/leagues?status=active');

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('leagues', $response['data']);

        // Should have 2 leagues (active and upcoming with schedule)
        $this->assertCount(2, $response['data']['leagues']);

        $leagueNames = array_column($response['data']['leagues'], 'name');
        $this->assertContains('Active League 1', $leagueNames);
        $this->assertContains('Upcoming with Schedule', $leagueNames);
    }

    public function testIndexFilterCompleted(): void
    {
        // Arrange - login as a user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Clean up existing leagues
        $leaguesTable = $this->fetchTable('Leagues');
        $leaguesTable->deleteAll('1 = 1');

        // Create leagues with different states
        $yesterday = DateTime::now()->modify('-1 day');
        $lastWeek = DateTime::now()->modify('-1 week');
        $lastMonth = DateTime::now()->modify('-1 month');
        $nextMonth = DateTime::now()->modify('+1 month');

        // Completed league - SHOULD appear
        $completed1 = $leaguesTable->newEntity([
            'name' => 'Completed League 1',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => $lastMonth,
            'end_date' => $lastWeek,
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($completed1);

        // Another completed league - SHOULD appear
        $completed2 = $leaguesTable->newEntity([
            'name' => 'Completed League 2',
            'ruleset_id' => 1,
            'day_of_week' => 'Tuesday',
            'time' => '19:00:00',
            'start_date' => DateTime::now()->modify('-2 months'),
            'end_date' => $yesterday,
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 75.00,
            'max_players' => 20,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($completed2);

        // Active league - SHOULD NOT appear
        $active = $leaguesTable->newEntity([
            'name' => 'Active League',
            'ruleset_id' => 1,
            'day_of_week' => 'Wednesday',
            'time' => '18:00:00',
            'start_date' => $yesterday,
            'end_date' => $nextMonth,
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($active);

        // Act - GET request with status=completed
        $this->get('/api/leagues?status=completed');

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('leagues', $response['data']);

        // Should have 2 completed leagues
        $this->assertCount(2, $response['data']['leagues']);

        $leagueNames = array_column($response['data']['leagues'], 'name');
        $this->assertContains('Completed League 1', $leagueNames);
        $this->assertContains('Completed League 2', $leagueNames);
    }

    public function testMyLeagues(): void
    {
        // Arrange - get a player user
        $usersTable = $this->fetchTable('Users');
        $players = $usersTable->find()->where(['role' => 'player'])->limit(2)->toArray();
        $this->assertGreaterThanOrEqual(2, count($players), 'Need at least 2 players in fixtures');

        $player = $players[0];
        $opponent = $players[1];

        $this->loginAsUser($player);

        // Clean up existing matches (but keep leagues/weeks from fixtures if any)
        $matchesTable = $this->fetchTable('Matches');
        $matchesTable->deleteAll([
            'OR' => [
                ['player1_id' => $player->id],
                ['player2_id' => $player->id],
            ],
        ]);

        $leaguesTable = $this->fetchTable('Leagues');
        $weeksTable = $this->fetchTable('Weeks');

        // Create leagues
        $league1 = $leaguesTable->newEntity([
            'name' => 'League 1',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-01-01',
            'end_date' => '2025-02-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($league1);

        // Wait a moment to ensure different created timestamps
        usleep(10000);

        $league2 = $leaguesTable->newEntity([
            'name' => 'League 2',
            'ruleset_id' => 1,
            'day_of_week' => 'Tuesday',
            'time' => '19:00:00',
            'start_date' => '2025-02-01',
            'end_date' => '2025-03-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($league2);

        usleep(10000);

        // League where player has no matches
        $league3 = $leaguesTable->newEntity([
            'name' => 'League 3 (no matches)',
            'ruleset_id' => 1,
            'day_of_week' => 'Wednesday',
            'time' => '18:00:00',
            'start_date' => '2025-03-01',
            'end_date' => '2025-04-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($league3);

        // Create weeks for leagues 1 and 2
        $week1 = $weeksTable->newEntity([
            'league_id' => $league1->id,
            'week_number' => 1,
            'scheduled_date' => '2025-01-06',
        ]);
        $weeksTable->save($week1);

        $week2 = $weeksTable->newEntity([
            'league_id' => $league2->id,
            'week_number' => 1,
            'scheduled_date' => '2025-02-03',
        ]);
        $weeksTable->save($week2);

        // Create matches where player is player1
        $match1 = $matchesTable->newEntity([
            'league_id' => $league1->id,
            'week_id' => $week1->id,
            'player1_id' => $player->id,
            'player2_id' => $opponent->id,
            'status' => 'scheduled',
            'match_order' => 1,
        ]);
        $matchesTable->save($match1);

        // Create match where player is player2
        $match2 = $matchesTable->newEntity([
            'league_id' => $league2->id,
            'week_id' => $week2->id,
            'player1_id' => $opponent->id,
            'player2_id' => $player->id,
            'status' => 'scheduled',
            'match_order' => 1,
        ]);
        $matchesTable->save($match2);

        // Act - GET request to my-leagues
        $this->get('/api/leagues/my-leagues');

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('leagues', $response['data']);

        // Should have 2 leagues (league1 and league2), not league3
        $this->assertCount(2, $response['data']['leagues']);

        $leagueNames = array_column($response['data']['leagues'], 'name');
        $this->assertContains('League 1', $leagueNames);
        $this->assertContains('League 2', $leagueNames);
        $this->assertNotContains('League 3 (no matches)', $leagueNames);

        // Verify they're sorted by created date descending (league2 should be first)
        $this->assertEquals('League 2', $response['data']['leagues'][0]['name']);
        $this->assertEquals('League 1', $response['data']['leagues'][1]['name']);
    }

    public function testMyLeaguesEmpty(): void
    {
        // Arrange - get a player user
        $usersTable = $this->fetchTable('Users');
        $player = $usersTable->find()->where(['role' => 'player'])->first();
        $this->loginAsUser($player);

        // Clean up all matches for this player
        $matchesTable = $this->fetchTable('Matches');
        $matchesTable->deleteAll([
            'OR' => [
                ['player1_id' => $player->id],
                ['player2_id' => $player->id],
            ],
        ]);

        // Act - GET request to my-leagues
        $this->get('/api/leagues/my-leagues');

        // Assert
        $this->assertResponseOk();
        $this->assertContentType('application/json');

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('leagues', $response['data']);

        // Should return empty array
        $this->assertCount(0, $response['data']['leagues']);
    }

    public function testMyLeaguesRequiresAuth(): void
    {
        // Act - try without authentication
        $this->get('/api/leagues/my-leagues');

        // Assert - should be unauthorized
        $this->assertResponseCode(401);
    }

    public function testMyLeaguesDistinctLeagues(): void
    {
        // Arrange - get players
        $usersTable = $this->fetchTable('Users');
        $players = $usersTable->find()->where(['role' => 'player'])->limit(3)->toArray();
        $this->assertGreaterThanOrEqual(3, count($players), 'Need at least 3 players in fixtures');

        $player = $players[0];
        $this->loginAsUser($player);

        // Clean up existing matches for this player
        $matchesTable = $this->fetchTable('Matches');
        $matchesTable->deleteAll([
            'OR' => [
                ['player1_id' => $player->id],
                ['player2_id' => $player->id],
            ],
        ]);

        $leaguesTable = $this->fetchTable('Leagues');
        $weeksTable = $this->fetchTable('Weeks');

        // Create one league
        $league = $leaguesTable->newEntity([
            'name' => 'Multi-Match League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-01-01',
            'end_date' => '2025-02-01',
            'duration' => 4,
            'is_marathon' => false,
            'cost' => 50.00,
            'max_players' => 16,
            'schedule_generated' => true,
        ]);
        $leaguesTable->save($league);

        // Use other players as opponents
        $opponents = [$players[1], $players[2]];

        // Create weeks
        $week1 = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 1,
            'scheduled_date' => '2025-01-06',
        ]);
        $weeksTable->save($week1);

        $week2 = $weeksTable->newEntity([
            'league_id' => $league->id,
            'week_number' => 2,
            'scheduled_date' => '2025-01-13',
        ]);
        $weeksTable->save($week2);

        // Create multiple matches in same league for this player
        $match1 = $matchesTable->newEntity([
            'league_id' => $league->id,
            'week_id' => $week1->id,
            'player1_id' => $player->id,
            'player2_id' => $opponents[0]->id,
            'status' => 'scheduled',
            'match_order' => 1,
        ]);
        $matchesTable->save($match1);

        $match2 = $matchesTable->newEntity([
            'league_id' => $league->id,
            'week_id' => $week2->id,
            'player1_id' => $player->id,
            'player2_id' => $opponents[1]->id,
            'status' => 'scheduled',
            'match_order' => 1,
        ]);
        $matchesTable->save($match2);

        // Act - GET request to my-leagues
        $this->get('/api/leagues/my-leagues');

        // Assert
        $this->assertResponseOk();

        $response = $this->getJsonResponse();
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('leagues', $response['data']);

        // Should have only 1 league despite multiple matches
        $this->assertCount(1, $response['data']['leagues']);
        $this->assertEquals('Multi-Match League', $response['data']['leagues'][0]['name']);
    }
}
