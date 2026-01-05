<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Model\Enum\LeagueStatus;
use App\Model\Table\ArenasTable;
use App\Model\Table\LeaguesTable;
use App\Model\Table\RegistrationsTable;
use App\Model\Table\WeeksTable;
use App\Service\Entity\LeagueService;
use App\Service\Entity\PlayerAxeNameService;
use Cake\Datasource\ResultSetDecorator;
use Cake\I18n\DateTime;
use Cake\ORM\Association\BelongsToMany;
use Cake\ORM\Entity;
use Cake\ORM\Query\SelectQuery;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Unit tests for LeagueService
 */
class LeagueServiceTest extends TestCase
{
    private LeagueService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new LeagueService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testCreateLeagueSuccessfully(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['newEntity', 'save']);

        $startDate = new DateTime('2025-01-13');
        $endDate = new DateTime('2025-03-03');

        $data = [
            'name' => 'Summer League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '19:00:00',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 0.0,
            'max_players' => 28,
            'min_players' => 12,
        ];

        $league = new Entity($data);
        $league->id = 1;

        // Configure mock to create and save league
        $leaguesTable->expects($this->once())
            ->method('newEntity')
            ->with($data)
            ->willReturn($league);

        $leaguesTable->expects($this->once())
            ->method('save')
            ->with($league)
            ->willReturn($league);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Act
        $result = $this->service->createLeague(
            name: 'Summer League',
            rulesetId: 1,
            dayOfWeek: 'Monday',
            time: '19:00:00',
            startDate: $startDate,
            endDate: $endDate,
            duration: 8,
            isMarathon: false,
            cost: 0.0,
            maxPlayers: 28,
        );

        // Assert
        $this->assertEquals(1, $result->id);
        $this->assertEquals('Summer League', $result->name);
    }

    public function testCreateLeagueThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['newEntity', 'save']);

        $startDate = new DateTime('2025-01-13');
        $endDate = new DateTime('2025-03-03');

        $data = [
            'name' => 'Test League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '19:00:00',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 0.0,
            'max_players' => 28,
            'min_players' => 12,
        ];

        $league = new Entity($data);

        // Configure mock to fail save
        $leaguesTable->expects($this->once())
            ->method('newEntity')
            ->with($data)
            ->willReturn($league);

        $leaguesTable->expects($this->once())
            ->method('save')
            ->with($league)
            ->willReturn(false);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Assert exception is thrown
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to create league');

        // Act
        $this->service->createLeague(
            name: 'Test League',
            rulesetId: 1,
            dayOfWeek: 'Monday',
            time: '19:00:00',
            startDate: $startDate,
            endDate: $endDate,
            duration: 8,
            isMarathon: false,
            cost: 0.0,
            maxPlayers: 28,
        );
    }

    public function testDeleteLeagueSuccessfully(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get', 'delete']);

        /** @var RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find']);

        /** @var WeeksTable&MockObject $weeksTable */
        $weeksTable = $this->getMockForModel('Weeks', ['find']);

        $league = new Entity(['id' => 1]);

        // Mock registrations query (0 registrations)
        $registrationsQuery = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();
        $registrationsQuery->expects($this->once())
            ->method('where')
            ->with(['league_id' => 1])
            ->willReturnSelf();
        $registrationsQuery->expects($this->once())
            ->method('count')
            ->willReturn(0);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($registrationsQuery);

        // Mock weeks query (0 weeks)
        $weeksQuery = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();
        $weeksQuery->expects($this->once())
            ->method('where')
            ->with(['league_id' => 1])
            ->willReturnSelf();
        $weeksQuery->expects($this->once())
            ->method('count')
            ->willReturn(0);

        $weeksTable->expects($this->once())
            ->method('find')
            ->willReturn($weeksQuery);

        // Configure mock to get and delete league
        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($league);

        $leaguesTable->expects($this->once())
            ->method('delete')
            ->with($league)
            ->willReturn(true);

        // Inject the mocks into the locator
        $this->getTableLocator()->set('Leagues', $leaguesTable);
        $this->getTableLocator()->set('Registrations', $registrationsTable);
        $this->getTableLocator()->set('Weeks', $weeksTable);

        // Act
        $result = $this->service->deleteLeague(1);

        // Assert
        $this->assertTrue($result);
    }

    public function testDeleteLeagueThrowsExceptionOnDeleteFailure(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get', 'delete']);

        /** @var RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find']);

        /** @var WeeksTable&MockObject $weeksTable */
        $weeksTable = $this->getMockForModel('Weeks', ['find']);

        $league = new Entity(['id' => 1]);

        // Mock registrations query (0 registrations)
        $registrationsQuery = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();
        $registrationsQuery->expects($this->once())
            ->method('where')
            ->with(['league_id' => 1])
            ->willReturnSelf();
        $registrationsQuery->expects($this->once())
            ->method('count')
            ->willReturn(0);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($registrationsQuery);

        // Mock weeks query (0 weeks)
        $weeksQuery = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();
        $weeksQuery->expects($this->once())
            ->method('where')
            ->with(['league_id' => 1])
            ->willReturnSelf();
        $weeksQuery->expects($this->once())
            ->method('count')
            ->willReturn(0);

        $weeksTable->expects($this->once())
            ->method('find')
            ->willReturn($weeksQuery);

        // Configure mock to fail delete
        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($league);

        $leaguesTable->expects($this->once())
            ->method('delete')
            ->with($league)
            ->willReturn(false);

        // Inject the mocks into the locator
        $this->getTableLocator()->set('Leagues', $leaguesTable);
        $this->getTableLocator()->set('Registrations', $registrationsTable);
        $this->getTableLocator()->set('Weeks', $weeksTable);

        // Assert exception is thrown
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to delete league');

        // Act
        $this->service->deleteLeague(1);
    }

    public function testDeleteLeagueThrowsExceptionWhenRegistrationsExist(): void
    {
        // Arrange
        /** @var RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find']);

        // Mock registrations query (3 registrations exist)
        $registrationsQuery = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();
        $registrationsQuery->expects($this->once())
            ->method('where')
            ->with(['league_id' => 1])
            ->willReturnSelf();
        $registrationsQuery->expects($this->once())
            ->method('count')
            ->willReturn(3);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($registrationsQuery);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Assert exception is thrown
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot delete league with 3 registration(s). Please move or remove all registrations first.');

        // Act
        $this->service->deleteLeague(1);
    }

    public function testDeleteLeagueThrowsExceptionWhenScheduleExists(): void
    {
        // Arrange
        /** @var RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find']);

        /** @var WeeksTable&MockObject $weeksTable */
        $weeksTable = $this->getMockForModel('Weeks', ['find']);

        // Mock registrations query (0 registrations)
        $registrationsQuery = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();
        $registrationsQuery->expects($this->once())
            ->method('where')
            ->with(['league_id' => 1])
            ->willReturnSelf();
        $registrationsQuery->expects($this->once())
            ->method('count')
            ->willReturn(0);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($registrationsQuery);

        // Mock weeks query (5 weeks exist)
        $weeksQuery = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();
        $weeksQuery->expects($this->once())
            ->method('where')
            ->with(['league_id' => 1])
            ->willReturnSelf();
        $weeksQuery->expects($this->once())
            ->method('count')
            ->willReturn(5);

        $weeksTable->expects($this->once())
            ->method('find')
            ->willReturn($weeksQuery);

        $this->getTableLocator()->set('Registrations', $registrationsTable);
        $this->getTableLocator()->set('Weeks', $weeksTable);

        // Assert exception is thrown
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Cannot delete league with generated schedule. Please delete the schedule first or contact support.');

        // Act
        $this->service->deleteLeague(1);
    }

    /**
     * Schedule generation involves complex logic with registrations and week creation
     */
    public function testGenerateScheduleWithComplexLogic(): void
    {
        $this->markTestSkipped('Complex schedule generation - use integration test');
    }

    public function testUpdateLeagueSuccessfully(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get', 'patchEntity', 'save']);

        $startDate = new DateTime('2025-01-13');
        $endDate = new DateTime('2025-03-03');

        $league = new Entity([
            'id' => 1,
            'name' => 'Original Name',
            'cost' => 50.00,
            'schedule_generated' => false,
        ]);

        $updateData = [
            'name' => 'Updated Name',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '19:00:00',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 75.00,
            'max_players' => 28,
            'min_players' => 12,
        ];

        $updatedLeague = new Entity([
            'id' => 1,
            'name' => 'Updated Name',
            'cost' => 75.00,
            'schedule_generated' => false,
        ]);

        // Configure mock
        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($league);

        $leaguesTable->expects($this->once())
            ->method('patchEntity')
            ->with($league, $updateData)
            ->willReturn($updatedLeague);

        $leaguesTable->expects($this->once())
            ->method('save')
            ->with($updatedLeague)
            ->willReturn($updatedLeague);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Act
        $result = $this->service->updateLeague(
            id: 1,
            name: 'Updated Name',
            rulesetId: 1,
            dayOfWeek: 'Monday',
            time: '19:00:00',
            startDate: $startDate,
            endDate: $endDate,
            duration: 8,
            isMarathon: false,
            cost: 75.00,
            minPlayers: 12,
            maxPlayers: 28,
        );

        // Assert
        $this->assertEquals('Updated Name', $result->name);
        $this->assertEquals(75.00, $result->cost);
    }

    public function testUpdateLeagueThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get', 'patchEntity', 'save']);

        $startDate = new DateTime('2025-01-13');
        $endDate = new DateTime('2025-03-03');

        $league = new Entity(['id' => 1, 'name' => 'Test League', 'schedule_generated' => false]);
        $updateData = [
            'name' => 'Updated Name',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '19:00:00',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 0.0,
            'max_players' => 28,
            'min_players' => 12,
        ];

        // Configure mock to fail save
        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($league);

        $leaguesTable->expects($this->once())
            ->method('patchEntity')
            ->with($league, $updateData)
            ->willReturn($league);

        $leaguesTable->expects($this->once())
            ->method('save')
            ->with($league)
            ->willReturn(false);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Assert exception is thrown
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to update league');

        // Act
        $this->service->updateLeague(
            id: 1,
            name: 'Updated Name',
            rulesetId: 1,
            dayOfWeek: 'Monday',
            time: '19:00:00',
            startDate: $startDate,
            endDate: $endDate,
            duration: 8,
            isMarathon: false,
            cost: 0.0,
            maxPlayers: 28,
        );
    }

    public function testUpdateLeagueWithDateChangesButNoScheduleGenerated(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get', 'patchEntity', 'save']);

        $newStartDate = new DateTime('2025-02-01');
        $endDate = new DateTime('2025-03-22');

        $league = new Entity([
            'id' => 1,
            'name' => 'Test League',
            'start_date' => '2025-01-01',
            'schedule_generated' => false, // Schedule not generated yet
        ]);

        $updateData = [
            'name' => 'Test League',
            'ruleset_id' => 1,
            'day_of_week' => 'Monday',
            'time' => '19:00:00',
            'start_date' => $newStartDate, // Changing date
            'end_date' => $endDate,
            'duration' => 8,
            'is_marathon' => false,
            'cost' => 0.0,
            'max_players' => 28,
            'min_players' => 12,
        ];

        $updatedLeague = new Entity([
            'id' => 1,
            'name' => 'Test League',
            'start_date' => '2025-02-01',
            'schedule_generated' => false,
        ]);

        // Configure mock
        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($league);

        $leaguesTable->expects($this->once())
            ->method('patchEntity')
            ->with($league, $updateData)
            ->willReturn($updatedLeague);

        $leaguesTable->expects($this->once())
            ->method('save')
            ->with($updatedLeague)
            ->willReturn($updatedLeague);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Act - should NOT trigger regenerateWeeks because schedule_generated is false
        $result = $this->service->updateLeague(
            id: 1,
            name: 'Test League',
            rulesetId: 1,
            dayOfWeek: 'Monday',
            time: '19:00:00',
            startDate: $newStartDate,
            endDate: $endDate,
            duration: 8,
            isMarathon: false,
            cost: 0.0,
            maxPlayers: 28,
        );

        // Assert
        $this->assertEquals('2025-02-01', $result->start_date);
    }

    /**
     * Test the protected getNextDayOfWeek method using reflection
     */
    public function testGetNextDayOfWeekWhenAlreadyOnTargetDay(): void
    {
        // Arrange
        $date = new DateTime('2025-01-06'); // Monday
        $targetDay = 'Monday';

        // Act - invoke protected method via reflection
        $result = $this->invokeGetNextDayOfWeek($date, $targetDay);

        // Assert - should return the same date
        $this->assertEquals('2025-01-06', $result->format('Y-m-d'));
        $this->assertEquals('Monday', $result->format('l'));
    }

    public function testGetNextDayOfWeekWhenNeedingToAdvance(): void
    {
        // Arrange
        $date = new DateTime('2025-01-06'); // Monday
        $targetDay = 'Friday';

        // Act - invoke protected method via reflection
        $result = $this->invokeGetNextDayOfWeek($date, $targetDay);

        // Assert - should advance to Friday
        $this->assertEquals('2025-01-10', $result->format('Y-m-d'));
        $this->assertEquals('Friday', $result->format('l'));
    }

    public function testGetNextDayOfWeekWithVariousDays(): void
    {
        // Arrange
        $date = new DateTime('2025-01-08'); // Wednesday
        $targetDay = 'Sunday';

        // Act - invoke protected method via reflection
        $result = $this->invokeGetNextDayOfWeek($date, $targetDay);

        // Assert - should advance to Sunday
        $this->assertEquals('2025-01-12', $result->format('Y-m-d'));
        $this->assertEquals('Sunday', $result->format('l'));
    }

    public function testGetNextDayOfWeekIsCaseInsensitive(): void
    {
        // Arrange
        $date = new DateTime('2025-01-06'); // Monday
        $targetDay = 'TUESDAY'; // Test uppercase

        // Act - invoke protected method via reflection
        $result = $this->invokeGetNextDayOfWeek($date, $targetDay);

        // Assert - should advance to Tuesday
        $this->assertEquals('2025-01-07', $result->format('Y-m-d'));
        $this->assertEquals('Tuesday', $result->format('l'));
    }

    public function testGetNextDayOfWeekDoesNotModifyOriginalDate(): void
    {
        // Arrange
        $date = new DateTime('2025-01-06'); // Monday
        $originalDate = $date->format('Y-m-d');
        $targetDay = 'Friday';

        // Act - invoke protected method via reflection
        $result = $this->invokeGetNextDayOfWeek($date, $targetDay);

        // Assert - original date should be unchanged
        $this->assertEquals($originalDate, $date->format('Y-m-d'));
        $this->assertEquals('2025-01-10', $result->format('Y-m-d'));
        $this->assertNotSame($date, $result);
    }

    /**
     * Helper method to invoke protected getNextDayOfWeek method using reflection
     *
     * @param DateTime $date Starting date
     * @param string $dayOfWeek Target day
     * @return DateTime Result date
     * @throws \ReflectionException
     */
    private function invokeGetNextDayOfWeek(DateTime $date, string $dayOfWeek): DateTime
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('getNextDayOfWeek');
        $method->setAccessible(true);

        return $method->invoke($this->service, $date, $dayOfWeek);
    }

    public function testCompleteLeagueSnapshotsAllApprovedRegistrations(): void
    {
        // Arrange
        /** @var RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find']);

        /** @var PlayerAxeNameService&MockObject $axeNameService */
        $axeNameService = $this->createMock(PlayerAxeNameService::class);

        $registration1 = new Entity(['user_id' => 10, 'league_id' => 1]);
        $registration2 = new Entity(['user_id' => 20, 'league_id' => 1]);
        $registration3 = new Entity(['user_id' => 30, 'league_id' => 1]);

        $registrations = new ResultSetDecorator([
            $registration1,
            $registration2,
            $registration3,
        ]);

        // Mock registrations query
        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'league_id' => 1,
                'status' => 'approved',
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('all')
            ->willReturn($registrations);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Track the calls to verify all user IDs are processed
        $calledWith = [];
        $axeNameService->expects($this->exactly(3))
            ->method('snapshotLeagueName')
            ->willReturnCallback(function ($userId, $leagueId) use (&$calledWith) {
                $calledWith[] = ['userId' => $userId, 'leagueId' => $leagueId];
            });

        // Act
        $this->service->completeLeague(1, $axeNameService);

        // Assert
        $this->assertEquals([
            ['userId' => 10, 'leagueId' => 1],
            ['userId' => 20, 'leagueId' => 1],
            ['userId' => 30, 'leagueId' => 1],
        ], $calledWith);
    }

    public function testCompleteLeagueWithNoRegistrations(): void
    {
        // Arrange
        /** @var RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find']);

        /** @var PlayerAxeNameService&MockObject $axeNameService */
        $axeNameService = $this->createMock(PlayerAxeNameService::class);

        $emptyRegistrations = new ResultSetDecorator([]);

        // Mock registrations query (no registrations)
        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'league_id' => 1,
                'status' => 'approved',
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('all')
            ->willReturn($emptyRegistrations);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Verify axeNameService is never called
        $axeNameService->expects($this->never())
            ->method('snapshotLeagueName');

        // Act
        $this->service->completeLeague(1, $axeNameService);

        // No explicit assertion needed - the mock expectations verify the behavior
    }

    public function testCompleteLeagueOnlySnapshotsApprovedRegistrations(): void
    {
        // Arrange
        /** @var RegistrationsTable&MockObject $registrationsTable */
        $registrationsTable = $this->getMockForModel('Registrations', ['find']);

        /** @var PlayerAxeNameService&MockObject $axeNameService */
        $axeNameService = $this->createMock(PlayerAxeNameService::class);

        $registration1 = new Entity(['user_id' => 10, 'league_id' => 1, 'status' => 'approved']);
        $registration2 = new Entity(['user_id' => 20, 'league_id' => 1, 'status' => 'approved']);

        $registrations = new ResultSetDecorator([
            $registration1,
            $registration2,
        ]);

        // Mock registrations query - should filter by status='approved'
        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with([
                'league_id' => 1,
                'status' => 'approved', // Only approved registrations
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('all')
            ->willReturn($registrations);

        $registrationsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Registrations', $registrationsTable);

        // Track the calls to verify correct user IDs
        $calledWith = [];
        $axeNameService->expects($this->exactly(2))
            ->method('snapshotLeagueName')
            ->willReturnCallback(function ($userId, $leagueId) use (&$calledWith) {
                $calledWith[] = ['userId' => $userId, 'leagueId' => $leagueId];
            });

        // Act
        $this->service->completeLeague(1, $axeNameService);

        // Assert
        $this->assertEquals([
            ['userId' => 10, 'leagueId' => 1],
            ['userId' => 20, 'leagueId' => 1],
        ], $calledWith);
    }

    public function testGenerateScheduleThrowsExceptionWhenNoArenasSelected(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get']);

        $league = new Entity([
            'id' => 1,
            'name' => 'Summer League',
            'min_players' => 12,
            'schedule_generated' => false,
            'arenas' => [], // No arenas selected
            'registrations' => [
                new Entity(['user_id' => 1]),
                new Entity(['user_id' => 2]),
                new Entity(['user_id' => 3]),
                new Entity(['user_id' => 4]),
                new Entity(['user_id' => 5]),
                new Entity(['user_id' => 6]),
                new Entity(['user_id' => 7]),
                new Entity(['user_id' => 8]),
                new Entity(['user_id' => 9]),
                new Entity(['user_id' => 10]),
                new Entity(['user_id' => 11]),
                new Entity(['user_id' => 12]),
            ],
        ]);

        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($league);

        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Expect exception
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('At least one arena must be selected before generating schedule');

        // Act
        $this->service->generateSchedule(1);
    }

    public function testGenerateScheduleSucceedsWhenArenasAreSelected(): void
    {
        // This test validates that the arena check passes when arenas are present
        // Full schedule generation logic is tested in integration tests
        $this->markTestSkipped('Full schedule generation logic tested in integration tests');
    }

    public function testGetLeagueSuccessfully(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get']);

        $league = new Entity(['id' => 1, 'name' => 'Test League']);

        $leaguesTable->expects($this->once())
            ->method('get')
            ->willReturnCallback(function ($id, ...$args) use ($league) {
                // Verify the ID
                $this->assertEquals(1, $id);

                // Verify contain is set correctly (passed as named argument)
                $this->assertEquals(['Rulesets', 'Weeks'], $args['contain'] ?? []);

                return $league;
            });

        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Act
        $result = $this->service->getLeague(1, ['Rulesets', 'Weeks']);

        // Assert
        $this->assertEquals(1, $result->id);
        $this->assertEquals('Test League', $result->name);
    }

    public function testGetLeagueWithoutContain(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get']);

        $league = new Entity(['id' => 1, 'name' => 'Test League']);

        $leaguesTable->expects($this->once())
            ->method('get')
            ->willReturnCallback(function ($id, ...$args) use ($league) {
                // Verify the ID
                $this->assertEquals(1, $id);

                // Extract options from named parameters
                $options = $args['options'] ?? $args[3] ?? [];

                // Verify contain is empty
                $this->assertEquals([], $options);

                return $league;
            });

        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Act
        $result = $this->service->getLeague(1);

        // Assert
        $this->assertEquals(1, $result->id);
    }

    public function testGetFilteredQueryWithNoStatus(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Rulesets', 'Registrations', 'Arenas'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with(['Leagues.start_date' => 'DESC'])
            ->willReturnSelf();

        $leaguesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Act
        $result = $this->service->getFilteredQuery(null);

        // Assert
        $this->assertSame($query, $result);
    }

    public function testGetFilteredQueryWithUpcomingStatus(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Rulesets', 'Registrations', 'Arenas'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with(['Leagues.start_date' => 'DESC'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('where')
            ->with($this->callback(function ($conditions) {
                return isset($conditions['Leagues.start_date >'])
                    && isset($conditions['Leagues.schedule_generated'])
                    && $conditions['Leagues.schedule_generated'] === false;
            }))
            ->willReturnSelf();

        $leaguesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Act
        $result = $this->service->getFilteredQuery(LeagueStatus::UPCOMING);

        // Assert
        $this->assertSame($query, $result);
    }

    public function testGetFilteredQueryWithActiveStatus(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Rulesets', 'Registrations', 'Arenas'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with(['Leagues.start_date' => 'DESC'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('where')
            ->with($this->callback(function ($conditions) {
                return isset($conditions['OR'])
                    && is_array($conditions['OR'])
                    && count($conditions['OR']) === 2;
            }))
            ->willReturnSelf();

        $leaguesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Act
        $result = $this->service->getFilteredQuery(LeagueStatus::ACTIVE);

        // Assert
        $this->assertSame($query, $result);
    }

    public function testGetFilteredQueryWithCompletedStatus(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['find']);

        $query = $this->getMockBuilder(SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Rulesets', 'Registrations', 'Arenas'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with(['Leagues.start_date' => 'DESC'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('where')
            ->with($this->callback(function ($conditions) {
                return isset($conditions['Leagues.end_date <']);
            }))
            ->willReturnSelf();

        $leaguesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Leagues', $leaguesTable);

        // Act
        $result = $this->service->getFilteredQuery(LeagueStatus::COMPLETED);

        // Assert
        $this->assertSame($query, $result);
    }

    public function testGetMyLeaguesSuccessfully(): void
    {
        // Complex query chaining with Collections is better tested in integration tests
        // This would require extensive mocking of query methods and Collection methods
        $this->markTestSkipped('Complex query with Collection methods tested in integration tests');
    }

    public function testGetMyLeaguesReturnsEmptyWhenNoMatches(): void
    {
        // Complex query chaining with Collections is better tested in integration tests
        $this->markTestSkipped('Complex query with Collection methods tested in integration tests');
    }

    public function testUpdateLeagueArenasSuccessfullyWithNoConflicts(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get', 'find', 'getAssociation']);
        /** @var ArenasTable&MockObject $arenasTable */
        $arenasTable = $this->getMockForModel('Arenas', ['find']);

        $league = new Entity([
            'id' => 1,
            'name' => 'Test League',
            'day_of_week' => 'Monday',
            'time' => '19:00:00',
        ]);

        $arena1 = new Entity(['id' => 1, 'name' => 'Arena 1']);
        $arena2 = new Entity(['id' => 2, 'name' => 'Arena 2']);
        $arenas = [$arena1, $arena2];

        $updatedLeague = new Entity([
            'id' => 1,
            'name' => 'Test League',
            'arenas' => $arenas,
        ]);

        // Mock Arenas association
        $arenasAssociation = $this->createMock(BelongsToMany::class);

        // Mock getAssociation() to return the Arenas association
        $leaguesTable->expects($this->once())
            ->method('getAssociation')
            ->with('Arenas')
            ->willReturn($arenasAssociation);

        // Mock get() to return league twice (initial and reload)
        $leaguesTable->expects($this->exactly(2))
            ->method('get')
            ->willReturnCallback(function ($id, ...$args) use ($league, $updatedLeague) {
                // First call returns league without arenas, second call with arenas
                static $callCount = 0;
                $callCount++;

                return $callCount === 1 ? $league : $updatedLeague;
            });

        // Mock find() to return no conflicting leagues
        $emptyQuery = $this->createMock(SelectQuery::class);
        $emptyQuery->method('contain')->willReturnSelf();
        $emptyQuery->method('where')->willReturnSelf();
        $emptyQuery->method('all')->willReturn(new ResultSetDecorator([]));

        $leaguesTable->expects($this->once())
            ->method('find')
            ->willReturn($emptyQuery);

        // Mock arenas find()
        $arenasResultSet = new ResultSetDecorator($arenas);
        $arenasQuery = $this->createMock(SelectQuery::class);
        $arenasQuery->method('where')->willReturnSelf();
        $arenasQuery->method('all')->willReturn($arenasResultSet);

        $arenasTable->expects($this->once())
            ->method('find')
            ->willReturn($arenasQuery);

        // Mock replaceLinks
        $arenasAssociation->expects($this->once())
            ->method('replaceLinks')
            ->with($league, $arenas);

        $this->getTableLocator()->set('Leagues', $leaguesTable);
        $this->getTableLocator()->set('Arenas', $arenasTable);

        // Act
        $result = $this->service->updateLeagueArenas(1, [1, 2]);

        // Assert
        $this->assertEquals(1, $result->id);
        $this->assertCount(2, $result->arenas);
    }

    public function testUpdateLeagueArenasThrowsExceptionOnConflict(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get', 'find']);
        /** @var ArenasTable&MockObject $arenasTable */
        $arenasTable = $this->getMockForModel('Arenas', ['find']);

        $league = new Entity([
            'id' => 1,
            'name' => 'Test League',
            'day_of_week' => 'Monday',
            'time' => '19:00:00',
        ]);

        $conflictingLeague = new Entity([
            'id' => 2,
            'name' => 'Conflicting League',
            'arenas' => [
                new Entity(['id' => 1, 'name' => 'Arena 1']),
            ],
        ]);

        $arena1 = new Entity(['id' => 1, 'name' => 'Arena 1']);

        // Mock get() to return league
        $leaguesTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($league);

        // Mock find() to return conflicting league
        $conflictQuery = $this->createMock(SelectQuery::class);
        $conflictQuery->method('contain')->willReturnSelf();
        $conflictQuery->method('where')->willReturnSelf();
        $conflictQuery->method('all')->willReturn(new ResultSetDecorator([$conflictingLeague]));

        $leaguesTable->expects($this->once())
            ->method('find')
            ->willReturn($conflictQuery);

        // Mock arenas find() to return arena name
        $arenasResultSet = new ResultSetDecorator([$arena1]);
        $arenasQuery = $this->createMock(SelectQuery::class);
        $arenasQuery->method('where')->willReturnSelf();
        $arenasQuery->method('all')->willReturn($arenasResultSet);

        $arenasTable->expects($this->once())
            ->method('find')
            ->willReturn($arenasQuery);

        $this->getTableLocator()->set('Leagues', $leaguesTable);
        $this->getTableLocator()->set('Arenas', $arenasTable);

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Arena conflict: Conflicting League is already using Arena 1 on Monday at 19:00:00');

        // Act
        $this->service->updateLeagueArenas(1, [1, 2]);
    }

    public function testUpdateLeagueArenasWithNoConflictingLeaguesDifferentTime(): void
    {
        // Arrange
        /** @var LeaguesTable&MockObject $leaguesTable */
        $leaguesTable = $this->getMockForModel('Leagues', ['get', 'find', 'getAssociation']);
        /** @var ArenasTable&MockObject $arenasTable */
        $arenasTable = $this->getMockForModel('Arenas', ['find']);

        $league = new Entity([
            'id' => 1,
            'name' => 'Test League',
            'day_of_week' => 'Monday',
            'time' => '19:00:00',
        ]);

        $arena1 = new Entity(['id' => 1, 'name' => 'Arena 1']);
        $arenas = [$arena1];

        $updatedLeague = new Entity([
            'id' => 1,
            'name' => 'Test League',
            'arenas' => $arenas,
        ]);

        // Mock Arenas association
        $arenasAssociation = $this->createMock(BelongsToMany::class);

        // Mock getAssociation() to return the Arenas association
        $leaguesTable->expects($this->once())
            ->method('getAssociation')
            ->with('Arenas')
            ->willReturn($arenasAssociation);

        // Mock get()
        $leaguesTable->expects($this->exactly(2))
            ->method('get')
            ->willReturnCallback(function ($id, ...$args) use ($league, $updatedLeague) {
                static $callCount = 0;
                $callCount++;

                return $callCount === 1 ? $league : $updatedLeague;
            });

        // Mock find() to return empty (no conflicts on same day/time)
        $emptyQuery = $this->createMock(SelectQuery::class);
        $emptyQuery->method('contain')->willReturnSelf();
        $emptyQuery->method('where')->willReturnSelf();
        $emptyQuery->method('all')->willReturn(new ResultSetDecorator([]));

        $leaguesTable->expects($this->once())
            ->method('find')
            ->willReturn($emptyQuery);

        // Mock arenas find()
        $arenasResultSet = new ResultSetDecorator($arenas);
        $arenasQuery = $this->createMock(SelectQuery::class);
        $arenasQuery->method('where')->willReturnSelf();
        $arenasQuery->method('all')->willReturn($arenasResultSet);

        $arenasTable->expects($this->once())
            ->method('find')
            ->willReturn($arenasQuery);

        // Mock replaceLinks
        $arenasAssociation->expects($this->once())
            ->method('replaceLinks')
            ->with($league, $arenas);

        $this->getTableLocator()->set('Leagues', $leaguesTable);
        $this->getTableLocator()->set('Arenas', $arenasTable);

        // Act
        $result = $this->service->updateLeagueArenas(1, [1]);

        // Assert
        $this->assertEquals(1, $result->id);
        $this->assertCount(1, $result->arenas);
    }
}
