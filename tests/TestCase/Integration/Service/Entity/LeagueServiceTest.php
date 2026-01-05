<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\BlackoutDateService;
use App\Service\Entity\LeagueService;
use App\Test\Fixture\ArenasFixture;
use App\Test\Fixture\BlackoutDatesFixture;
use App\Test\Fixture\LeagueArenasFixture;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\RegistrationsFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\Fixture\WeeksFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\I18n\DateTime;

class LeagueServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        LeaguesFixture::class,
        WeeksFixture::class,
        RegistrationsFixture::class,
        BlackoutDatesFixture::class,
        ArenasFixture::class,
        LeagueArenasFixture::class,
    ];

    protected LeagueService $service;
    protected BlackoutDateService $blackoutDateService;

    public function setUp(): void
    {
        parent::setUp();
        $this->blackoutDateService = new BlackoutDateService();
        $this->service = new LeagueService($this->blackoutDateService);
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testCreateLeagueSuccessfully(): void
    {
        // Arrange
        $data = [
            'name' => 'Test League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '18:00:00',
            'start_date' => '2025-01-01',
            'end_date' => '2025-03-01',
            'duration' => 8,
            'cost' => 50.00,
            'max_players' => 28,
        ];

        $league = $this->createLeague($data);

        // Assert
        $this->assertNotNull($league->id);
        $this->assertEquals('Test League', $league->name);
        $this->assertEquals(8, $league->duration);
    }

    public function testCreateLeagueThrowsExceptionOnInvalidData(): void
    {
        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to create league');

        // Act
        $this->createLeague(['name' => '']); // Invalid - empty name
    }

    public function testDeleteLeagueSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();

        $leaguesTable = $this->getTableLocator()->get('Leagues');
        $this->assertTrue($leaguesTable->exists(['id' => $league->id]));

        // Act
        $result = $this->service->deleteLeague($league->id);

        // Assert
        $this->assertTrue($result);
        $this->assertFalse($leaguesTable->exists(['id' => $league->id]));
    }

    public function testDeleteLeagueThrowsExceptionOnInvalidId(): void
    {
        // Arrange
        $invalidLeagueId = 99999;

        // Assert
        $this->expectException(RecordNotFoundException::class);

        // Act
        $this->service->deleteLeague($invalidLeagueId);
    }

    public function testGenerateScheduleCreatesWeeks(): void
    {
        // Arrange
        $league = $this->createLeague();
        $this->createApprovedRegistrations($league->id, 12);

        $weeksTable = $this->getTableLocator()->get('Weeks');
        $initialWeekCount = $weeksTable->find()
            ->where(['league_id' => $league->id])
            ->count();

        // Act
        $league = $this->service->generateSchedule($league->id);

        // Assert
        $finalWeekCount = $weeksTable->find()
            ->where(['league_id' => $league->id])
            ->count();
        $this->assertGreaterThan($initialWeekCount, $finalWeekCount);
        $this->assertTrue($league->schedule_generated);
    }

    public function testGenerateScheduleCreatesMatches(): void
    {
        // Arrange
        $league = $this->createLeague();
        $this->createApprovedRegistrations($league->id, 12);

        $matchesTable = $this->getTableLocator()->get('Matches');
        $initialMatchCount = $matchesTable->find()
            ->where(['league_id' => $league->id])
            ->count();

        // Act
        $updatedLeague = $this->service->generateSchedule($league->id);

        // Assert
        $finalMatchCount = $matchesTable->find()
            ->where(['league_id' => $league->id])
            ->count();
        $this->assertGreaterThan($initialMatchCount, $finalMatchCount);
    }

    public function testGenerateScheduleThrowsExceptionIfAlreadyGenerated(): void
    {
        // Arrange
        $league = $this->createLeague();
        $this->createApprovedRegistrations($league->id, 12);

        // Generate schedule once
        $this->service->generateSchedule($league->id);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Schedule already generated');

        // Act - Try to generate again
        $this->service->generateSchedule($league->id);
    }

    public function testGenerateScheduleThrowsExceptionForInvalidPlayerCount(): void
    {
        // Arrange
        $league = $this->createLeague();
        // Create only 1 approved registration (invalid - need 12)
        $this->createApprovedRegistrations($league->id, 1);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('League must have at least 12 players');

        // Act
        $this->service->generateSchedule($league->id);
    }

    private function createLeagueData(array $data = []): array
    {
        $startDate = $this->faker->dateTimeBetween('+1 week', '+2 months');
        $duration = $this->faker->numberBetween(4, 8); // Max 8 per validation
        $endDate = (clone $startDate)->modify("+{$duration} weeks");

        $defaults = [
            'name' => ucfirst($this->faker->words(2, true)) . ' League',
            'ruleset_id' => 1,
            'day_of_week' => $this->faker->dayOfWeek(),
            'time' => $this->faker->time('H:i:s'),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'duration' => $duration,
            'is_marathon' => true, // Required to not be empty
            'cost' => $this->faker->randomFloat(2, 30, 100),
            'min_players' => 12,
            'max_players' => $this->faker->randomElement([12, 16, 20, 24, 28]),
        ];

        return array_merge($defaults, $data);
    }

    private function createLeague(array $data = []): object
    {
        $leagueData = $this->createLeagueData($data);

        $league = $this->service->createLeague(
            name: $leagueData['name'],
            rulesetId: (int) $leagueData['ruleset_id'],
            dayOfWeek: $leagueData['day_of_week'],
            time: $leagueData['time'],
            startDate: new DateTime($leagueData['start_date']),
            endDate: new DateTime($leagueData['end_date']),
            duration: (int) $leagueData['duration'],
            isMarathon: (bool) $leagueData['is_marathon'],
            cost: (float) $leagueData['cost'],
            minPlayers: (int) ($leagueData['min_players'] ?? 12),
            maxPlayers: isset($leagueData['max_players']) ? (int) $leagueData['max_players'] : null,
        );

        // Associate arenas with the league (required for schedule generation)
        $this->associateArenasWithLeague($league->id);

        return $league;
    }

    private function associateArenasWithLeague(int $leagueId): void
    {
        $leagueArenasTable = $this->getTableLocator()->get('LeagueArenas');
        $arenasTable = $this->getTableLocator()->get('Arenas');

        // Get active arenas from fixture
        $arenas = $arenasTable->find()
            ->where(['is_active' => true])
            ->toArray();

        foreach ($arenas as $arena) {
            $leagueArena = $leagueArenasTable->newEntity([
                'league_id' => $leagueId,
                'arena_id' => $arena->id,
            ]);
            $leagueArenasTable->save($leagueArena);
        }
    }

    private function updateLeague(int $id, array $updates): object
    {
        $leaguesTable = $this->getTableLocator()->get('Leagues');
        $league = $leaguesTable->get($id);

        // Merge updates with existing values
        $data = [
            'name' => $updates['name'] ?? $league->name,
            'ruleset_id' => $updates['ruleset_id'] ?? $league->ruleset_id,
            'day_of_week' => $updates['day_of_week'] ?? $league->day_of_week,
            'time' => $updates['time'] ?? $league->time->format('H:i:s'),
            'start_date' => $updates['start_date'] ?? $league->start_date->format('Y-m-d'),
            'end_date' => $updates['end_date'] ?? $league->end_date->format('Y-m-d'),
            'duration' => $updates['duration'] ?? $league->duration,
            'is_marathon' => $updates['is_marathon'] ?? $league->is_marathon,
            'cost' => $updates['cost'] ?? $league->cost,
            'min_players' => $updates['min_players'] ?? $league->min_players,
            'max_players' => $updates['max_players'] ?? $league->max_players,
        ];

        return $this->service->updateLeague(
            id: $id,
            name: $data['name'],
            rulesetId: (int) $data['ruleset_id'],
            dayOfWeek: $data['day_of_week'],
            time: $data['time'],
            startDate: new DateTime($data['start_date']),
            endDate: new DateTime($data['end_date']),
            duration: (int) $data['duration'],
            isMarathon: (bool) $data['is_marathon'],
            cost: (float) $data['cost'],
            minPlayers: (int) $data['min_players'],
            maxPlayers: $data['max_players'] !== null ? (int) $data['max_players'] : null,
        );
    }

    private function createApprovedRegistrations(int $leagueId, int $count): void
    {
        $registrationsTable = $this->getTableLocator()->get('Registrations');
        $usersTable = $this->getTableLocator()->get('Users');

        // Get existing users from fixture
        $users = $usersTable->find()->limit($count)->toArray();

        foreach ($users as $user) {
            $registration = $registrationsTable->newEntity([
                'league_id' => $leagueId,
                'user_id' => $user->id,
                'status' => 'approved',
                'amount' => $this->faker->randomFloat(2, 30, 100),
                'registration_date' => $this->faker->dateTimeThisMonth(),
                'approved_date' => $this->faker->dateTimeThisMonth(),
            ]);

            $registrationsTable->save($registration);
        }
    }

    // ========== Blackout Date Integration Tests ==========

    public function testGenerateScheduleWithBlackoutInMiddle(): void
    {
        // Arrange - Create Christmas Week blackout
        $blackoutDatesTable = $this->getTableLocator()->get('BlackoutDates');
        $blackout = $blackoutDatesTable->newEntity([
            'name' => 'Christmas Week',
            'description' => 'Holiday closure for Christmas',
            'start_date' => '2025-12-23',
            'end_date' => '2025-12-27',
            'is_active' => true,
        ]);
        $result = $blackoutDatesTable->save($blackout);
        $this->assertNotFalse($result, 'Blackout should be saved successfully');

        // Verify blackout was saved
        $savedBlackouts = $blackoutDatesTable->find()->where(['is_active' => true])->toArray();
        $this->assertGreaterThan(0, count($savedBlackouts), 'Should have at least one active blackout');

        // Verify BlackoutDateService can find the blackout
        $testDate = new DateTime('2025-12-23');
        $foundBlackout = $this->blackoutDateService->isDateBlackedOut($testDate);
        $this->assertNotNull($foundBlackout, 'BlackoutDateService should find blackout for Dec 23');

        // Create a league on Tuesdays so week 4 falls on Dec 23 (in blackout)
        $league = $this->createLeague([
            'start_date' => '2025-12-02', // Tuesday, 3 weeks before Christmas
            'day_of_week' => 'Tuesday',
            'duration' => 4,
        ]);
        $this->createApprovedRegistrations($league->id, 12);

        // Act
        $league = $this->service->generateSchedule($league->id);

        // Assert
        $weeksTable = $this->getTableLocator()->get('Weeks');
        $allWeeks = $weeksTable->find()
            ->where(['league_id' => $league->id])
            ->orderBy(['scheduled_date' => 'ASC'])
            ->toArray();

        // Should have 5 total weeks (4 regular + 1 week-off for Christmas)
        $this->assertCount(5, $allWeeks, sprintf(
            'Expected 5 weeks but got %d. Weeks: %s',
            count($allWeeks),
            implode(', ', array_map(fn($w) => $w->scheduled_date->format('Y-m-d'), $allWeeks)),
        ));

        // Check for week-off marker
        $weekOffWeeks = $weeksTable->find()
            ->where(['league_id' => $league->id, 'is_week_off' => true])
            ->toArray();
        $this->assertCount(1, $weekOffWeeks);
        $this->assertEquals('Christmas Week', $weekOffWeeks[0]->week_off_reason);

        // Check that regular weeks are numbered 1-4
        $regularWeeks = $weeksTable->find()
            ->where(['league_id' => $league->id, 'is_week_off' => false])
            ->orderBy(['week_number' => 'ASC'])
            ->toArray();
        $this->assertCount(4, $regularWeeks);
        $this->assertEquals(1, $regularWeeks[0]->week_number);
        $this->assertEquals(4, $regularWeeks[3]->week_number);

        // Verify week dates: Dec 2, Dec 9, Dec 16, [blackout Dec 23], Dec 30
        $this->assertEquals('2025-12-02', $regularWeeks[0]->scheduled_date->format('Y-m-d'));
        $this->assertEquals('2025-12-30', $regularWeeks[3]->scheduled_date->format('Y-m-d'));
    }

    public function testGenerateScheduleWithBlackoutAtStart(): void
    {
        // Arrange - Use fixture blackout (Christmas Week starts Dec 23, which is Tuesday)
        // Start league on Monday Dec 22, which will hit blackout on Tuesday
        $league = $this->createLeague([
            'start_date' => '2025-12-22', // Monday, next day is Christmas blackout start
            'day_of_week' => 'Monday',
            'duration' => 3,
        ]);
        $this->createApprovedRegistrations($league->id, 12);

        // Act
        $league = $this->service->generateSchedule($league->id);

        // Assert
        $weeksTable = $this->getTableLocator()->get('Weeks');
        $allWeeks = $weeksTable->find()
            ->where(['league_id' => $league->id])
            ->orderBy(['scheduled_date' => 'ASC'])
            ->toArray();

        // First week (Dec 22) should be regular since it's before blackout
        $this->assertFalse($allWeeks[0]->is_week_off);
        $this->assertEquals(1, $allWeeks[0]->week_number);

        // Second week would be Dec 29 (after Christmas blackout)
        $this->assertFalse($allWeeks[1]->is_week_off);
        $this->assertEquals(2, $allWeeks[1]->week_number);

        // Should have 3 regular weeks total (no blackout hit since league is on Mondays)
        $regularWeeks = $weeksTable->find()
            ->where(['league_id' => $league->id, 'is_week_off' => false])
            ->toArray();
        $this->assertCount(3, $regularWeeks);
    }

    public function testGenerateScheduleWithMultiDayBlackout(): void
    {
        // Arrange - Create New Year blackout (multi-day: Dec 31, 2025 - Jan 2, 2026)
        $blackoutDatesTable = $this->getTableLocator()->get('BlackoutDates');
        $blackout = $blackoutDatesTable->newEntity([
            'name' => 'New Year',
            'description' => 'New Year holiday',
            'start_date' => '2025-12-31',
            'end_date' => '2026-01-02',
            'is_active' => true,
        ]);
        $blackoutDatesTable->save($blackout);

        // Start league on Thursday Jan 1, 2026 (middle of blackout period)
        $league = $this->createLeague([
            'start_date' => '2026-01-01', // Thursday, during New Year blackout
            'day_of_week' => 'Thursday',
            'duration' => 3,
        ]);
        $this->createApprovedRegistrations($league->id, 12);

        // Act
        $league = $this->service->generateSchedule($league->id);

        // Assert
        $weeksTable = $this->getTableLocator()->get('Weeks');
        $weekOffWeeks = $weeksTable->find()
            ->where(['league_id' => $league->id, 'is_week_off' => true])
            ->toArray();

        $this->assertCount(1, $weekOffWeeks);
        $this->assertEquals('New Year', $weekOffWeeks[0]->week_off_reason);

        // First regular week should be after the blackout ends (next Thursday after Jan 2)
        $regularWeeks = $weeksTable->find()
            ->where(['league_id' => $league->id, 'is_week_off' => false])
            ->orderBy(['week_number' => 'ASC'])
            ->toArray();

        $expectedDate = new DateTime('2026-01-08'); // Thursday after New Year blackout ends
        $this->assertEquals($expectedDate->format('Y-m-d'), $regularWeeks[0]->scheduled_date->format('Y-m-d'));
        $this->assertCount(3, $regularWeeks);
    }

    public function testUpdateLeagueSuccessfully(): void
    {
        // Arrange
        $league = $this->createLeague();
        $originalName = $league->name;

        $updateData = [
            'name' => 'Updated League Name',
            'cost' => 75.00,
        ];

        // Act
        $updatedLeague = $this->updateLeague($league->id, $updateData);

        // Assert
        $this->assertEquals('Updated League Name', $updatedLeague->name);
        $this->assertEquals(75.00, $updatedLeague->cost);
        $this->assertNotEquals($originalName, $updatedLeague->name);
    }

    public function testUpdateLeagueRegeneratesWeeksWhenDatesChange(): void
    {
        // Arrange
        $league = $this->createLeague([
            'start_date' => '2025-05-05',
            'duration' => 4,
        ]);
        $this->createApprovedRegistrations($league->id, 12);
        $league = $this->service->generateSchedule($league->id);

        $weeksTable = $this->getTableLocator()->get('Weeks');
        $originalWeeksCount = $weeksTable->find()
            ->where(['league_id' => $league->id])
            ->count();

        // Act - Update start date (should trigger regeneration)
        $updateData = [
            'start_date' => '2025-05-12', // One week later
            'duration' => 4,
        ];
        $updatedLeague = $this->updateLeague($league->id, $updateData);

        // Assert
        $newWeeksCount = $weeksTable->find()
            ->where(['league_id' => $league->id])
            ->count();

        // Weeks should have been regenerated
        $this->assertEquals($originalWeeksCount, $newWeeksCount);

        // First week should have new date
        $firstWeek = $weeksTable->find()
            ->where(['league_id' => $league->id, 'week_number' => 1])
            ->first();
        $expectedDate = new DateTime('2025-05-12');
        $this->assertEquals($expectedDate->format('Y-m-d'), $firstWeek->scheduled_date->format('Y-m-d'));
    }

    public function testUpdateLeaguePreservesMatchesWhenRegenerating(): void
    {
        // Arrange
        $league = $this->createLeague([
            'start_date' => '2025-06-02',
            'day_of_week' => 'Monday',
            'duration' => 4,
        ]);
        $this->createApprovedRegistrations($league->id, 12);
        $league = $this->service->generateSchedule($league->id);

        $matchesTable = $this->getTableLocator()->get('Matches');
        $weeksTable = $this->getTableLocator()->get('Weeks');

        $originalMatchCount = $matchesTable->find()
            ->where(['league_id' => $league->id])
            ->count();
        $originalWeekCount = $weeksTable->find()
            ->where(['league_id' => $league->id, 'is_week_off' => false])
            ->count();

        // Verify initial state - 4 players = 6 matches per round, 1 round = 6 matches
        $this->assertGreaterThan(0, $originalMatchCount, 'Should have matches after generating schedule');
        $this->assertEquals(4, $originalWeekCount, 'Should have 4 weeks initially');

        // Act - Update duration (should regenerate weeks but preserve matches)
        $updateData = [
            'duration' => 5, // Add one more week
        ];
        $this->updateLeague($league->id, $updateData);

        // Assert - Weeks should be updated
        $newWeekCount = $weeksTable->find()
            ->where(['league_id' => $league->id, 'is_week_off' => false])
            ->count();
        $this->assertEquals(5, $newWeekCount, 'Should have 5 weeks after update');

        // Assert - Matches should still exist and be reassigned to new weeks
        $newMatchCount = $matchesTable->find()
            ->where(['league_id' => $league->id])
            ->count();
        $this->assertEquals($originalMatchCount, $newMatchCount, 'Match count should be preserved');

        // Verify all matches have valid week_id assignments
        $matchesWithNullWeek = $matchesTable->find()
            ->where(['league_id' => $league->id, 'week_id IS' => null])
            ->count();
        $this->assertEquals(0, $matchesWithNullWeek, 'All matches should have week assignments');
    }

    public function testGenerateScheduleWithInactiveBlackout(): void
    {
        // Arrange - Create an inactive blackout that should be ignored
        $blackoutDatesTable = $this->getTableLocator()->get('BlackoutDates');
        $blackout = $blackoutDatesTable->newEntity([
            'name' => 'Inactive Tournament',
            'start_date' => '2025-07-07',
            'end_date' => '2025-07-07',
            'is_active' => false, // Inactive
        ]);
        $blackoutDatesTable->save($blackout);

        $league = $this->createLeague([
            'start_date' => '2025-07-07', // Same as blackout
            'day_of_week' => 'Monday',
            'duration' => 3,
        ]);
        $this->createApprovedRegistrations($league->id, 12);

        // Act
        $league = $this->service->generateSchedule($league->id);

        // Assert - No week-off should be created since blackout is inactive
        $weeksTable = $this->getTableLocator()->get('Weeks');
        $weekOffWeeks = $weeksTable->find()
            ->where(['league_id' => $league->id, 'is_week_off' => true])
            ->toArray();
        $this->assertCount(0, $weekOffWeeks);

        // Should have exactly 3 regular weeks
        $regularWeeks = $weeksTable->find()
            ->where(['league_id' => $league->id, 'is_week_off' => false])
            ->toArray();
        $this->assertCount(3, $regularWeeks);
    }
}
