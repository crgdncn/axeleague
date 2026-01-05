<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\WeekService;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\MatchesFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\Fixture\WeeksFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

class WeekServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        LeaguesFixture::class,
        WeeksFixture::class,
        MatchesFixture::class,
    ];

    protected WeekService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new WeekService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetWeeksByLeagueReturnsWeeksInOrder(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week1 = $this->createWeek($league->id, 1);
        $week3 = $this->createWeek($league->id, 3);
        $week2 = $this->createWeek($league->id, 2);

        // Act
        $weeks = $this->service->getWeeksByLeague($league->id);

        // Assert
        $this->assertCount(3, $weeks);
        $this->assertEquals(1, $weeks[0]->week_number);
        $this->assertEquals(2, $weeks[1]->week_number);
        $this->assertEquals(3, $weeks[2]->week_number);
    }

    public function testGetWeeksByLeagueReturnsEmptyArrayWhenNoWeeks(): void
    {
        // Arrange
        $league = $this->createLeague();

        // Act
        $weeks = $this->service->getWeeksByLeague($league->id);

        // Assert
        $this->assertIsArray($weeks);
        $this->assertCount(0, $weeks);
    }

    public function testGetWeeksByLeagueContainsMatches(): void
    {
        // Arrange
        $league = $this->createLeague();
        $week = $this->createWeek($league->id, 1);
        $users = $this->getUsers(2);
        $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);

        // Act
        $weeks = $this->service->getWeeksByLeague($league->id);

        // Assert
        $this->assertCount(1, $weeks);
        $this->assertNotEmpty($weeks[0]->matches);
        $this->assertCount(1, $weeks[0]->matches);
    }

    private function createLeague(): object
    {
        $leaguesTable = $this->getTableLocator()->get('Leagues');
        $startDate = $this->faker->dateTimeBetween('+1 week', '+2 months');
        $duration = $this->faker->numberBetween(4, 8);

        $league = $leaguesTable->newEntity([
            'name' => ucfirst($this->faker->words(2, true)) . ' League',
            'ruleset_id' => 1,
            'day_of_week' => $this->faker->dayOfWeek(),
            'time' => $this->faker->time('H:i:s'),
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => (clone $startDate)->modify("+{$duration} weeks")->format('Y-m-d'),
            'duration' => $duration,
            'is_marathon' => true,
            'cost' => $this->faker->randomFloat(2, 30, 100),
            'max_players' => $this->faker->randomElement([12, 16, 20, 24, 28]),
        ]);

        $leaguesTable->save($league);

        return $league;
    }

    private function createWeek(int $leagueId, int $weekNumber): object
    {
        $weeksTable = $this->getTableLocator()->get('Weeks');

        $week = $weeksTable->newEntity([
            'league_id' => $leagueId,
            'week_number' => $weekNumber,
            'scheduled_date' => $this->faker->dateTimeBetween('+1 week', '+2 months')->format('Y-m-d'),
        ]);

        $weeksTable->save($week);

        return $week;
    }

    private function createMatch(int $leagueId, int $weekId, int $player1Id, int $player2Id): object
    {
        $matchesTable = $this->getTableLocator()->get('Matches');

        $match = $matchesTable->newEntity([
            'league_id' => $leagueId,
            'week_id' => $weekId,
            'player1_id' => $player1Id,
            'player2_id' => $player2Id,
            'match_order' => 1,
            'status' => 'scheduled',
        ]);

        $matchesTable->save($match);

        return $match;
    }

    private function getUsers(int $count): array
    {
        $usersTable = $this->getTableLocator()->get('Users');

        return $usersTable->find()->limit($count)->toArray();
    }
}
