<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\RoundService;
use App\Test\Fixture\LeaguesFixture;
use App\Test\Fixture\MatchesFixture;
use App\Test\Fixture\RoundsFixture;
use App\Test\Fixture\RoundVersionsFixture;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\Fixture\WeeksFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

class RoundServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
        LeaguesFixture::class,
        WeeksFixture::class,
        MatchesFixture::class,
        RoundsFixture::class,
        RoundVersionsFixture::class,
    ];

    protected RoundService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new RoundService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetRoundVersionReturnsCurrentVersion(): void
    {
        // Arrange
        $round = $this->createRound();

        // Act
        $version = $this->service->getRoundVersion($round->id);

        // Assert
        $this->assertEquals(1, $version);
    }

    public function testGetRoundVersionThrowsExceptionForInvalidId(): void
    {
        // Assert
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->getRoundVersion(99999);
    }

    public function testGetRoundChangesReturnsNoChangesWhenNoneExist(): void
    {
        // Arrange
        $round = $this->createRound();

        // Act
        $result = $this->service->getRoundChanges($round->id, 0);

        // Assert
        $this->assertIsArray($result);
        $this->assertArrayHasKey('has_changes', $result);
        $this->assertArrayHasKey('current_version', $result);
        $this->assertArrayHasKey('round', $result);
        $this->assertArrayHasKey('changes', $result);
        $this->assertFalse($result['has_changes']);
        $this->assertEquals(1, $result['current_version']);
        $this->assertEmpty($result['changes']);
    }

    public function testGetRoundChangesReturnsChangesAfterVersion(): void
    {
        // Arrange
        $round = $this->createRound();
        $users = $this->getUsers(1);
        $this->createRoundVersion($round->id, 2, $users[0]->id, 'throw_added');
        $this->createRoundVersion($round->id, 3, $users[0]->id, 'throw_corrected');

        // Update round version
        $roundsTable = $this->getTableLocator()->get('Rounds');
        $round = $roundsTable->get($round->id);
        $round->current_version = 3;
        $roundsTable->save($round);

        // Act
        $result = $this->service->getRoundChanges($round->id, 1);

        // Assert
        $this->assertTrue($result['has_changes']);
        $this->assertEquals(3, $result['current_version']);
        $this->assertCount(2, $result['changes']);
        $this->assertEquals(2, $result['changes'][0]->version);
        $this->assertEquals('throw_added', $result['changes'][0]->change_type);
        $this->assertEquals(3, $result['changes'][1]->version);
        $this->assertEquals('throw_corrected', $result['changes'][1]->change_type);
    }

    public function testGetRoundChangesIncludesRoundData(): void
    {
        // Arrange
        $round = $this->createRound();

        // Act
        $result = $this->service->getRoundChanges($round->id, 0);

        // Assert
        $this->assertNotNull($result['round']);
        $this->assertEquals($round->id, $result['round']->id);
        $this->assertNotNull($result['round']->match);
        $this->assertNotNull($result['round']->match->league);
        $this->assertNotNull($result['round']->match->league->ruleset);
    }

    private function createRound(): object
    {
        $league = $this->createLeague();
        $week = $this->createWeek($league->id, 1);
        $users = $this->getUsers(2);
        $match = $this->createMatch($league->id, $week->id, $users[0]->id, $users[1]->id);

        $roundsTable = $this->getTableLocator()->get('Rounds');
        $round = $roundsTable->newEntity([
            'match_id' => $match->id,
            'round_number' => 1,
            'is_complete' => false,
            'is_tiebreak' => false,
            'player1_score' => 0,
            'player2_score' => 0,
            'current_version' => 1,
        ]);

        $roundsTable->save($round);

        return $round;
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

    private function createRoundVersion(int $roundId, int $version, int $updatedBy, string $changeType): object
    {
        $roundVersionsTable = $this->getTableLocator()->get('RoundVersions');

        $roundVersion = $roundVersionsTable->newEntity([
            'round_id' => $roundId,
            'version' => $version,
            'updated_by' => $updatedBy,
            'change_type' => $changeType,
        ]);

        $roundVersionsTable->save($roundVersion);

        return $roundVersion;
    }

    private function getUsers(int $count): array
    {
        $usersTable = $this->getTableLocator()->get('Users');

        return $usersTable->find()->limit($count)->toArray();
    }
}
