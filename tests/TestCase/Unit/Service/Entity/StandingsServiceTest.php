<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\PlayerAxeNameService;
use App\Service\Entity\StandingsService;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Unit tests for StandingsService
 *
 * Tests standings calculation and tiebreaker logic
 * Integration tests verify actual database queries
 */
class StandingsServiceTest extends TestCase
{
    private StandingsService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new StandingsService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetLeagueStandingsWithoutAxeNameService(): void
    {
        // Arrange
        /** @var \App\Model\Table\PlayerStatisticsTable&MockObject $statsTable */
        $statsTable = $this->getMockForModel('PlayerStatistics', ['find']);

        $user1 = new Entity(['id' => 1, 'name' => 'Player One']);
        $user2 = new Entity(['id' => 2, 'name' => 'Player Two']);

        $stat1 = new Entity([
            'user_id' => 1,
            'league_id' => 10,
            'matches_won' => 5,
            'rounds_won' => 15,
            'total_points' => 300,
        ]);
        $stat1->user = $user1;

        $stat2 = new Entity([
            'user_id' => 2,
            'league_id' => 10,
            'matches_won' => 3,
            'rounds_won' => 10,
            'total_points' => 200,
        ]);
        $stat2->user = $user2;

        // Mock query
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['league_id' => 10])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Users'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with([
                'matches_won' => 'DESC',
                'rounds_won' => 'DESC',
                'total_points' => 'DESC',
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$stat1, $stat2]);

        $statsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerStatistics', $statsTable);

        // Act
        $result = $this->service->getLeagueStandings(10);

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals(1, $result[0]->position);
        $this->assertEquals(2, $result[1]->position);
        $this->assertObjectNotHasProperty('display_name', $result[0]->user);
        $this->assertObjectNotHasProperty('display_name', $result[1]->user);
    }

    public function testGetLeagueStandingsWithAxeNameService(): void
    {
        // Arrange
        /** @var \App\Model\Table\PlayerStatisticsTable&MockObject $statsTable */
        $statsTable = $this->getMockForModel('PlayerStatistics', ['find']);

        /** @var PlayerAxeNameService&MockObject $axeNameService */
        $axeNameService = $this->createMock(PlayerAxeNameService::class);

        $user1 = new Entity(['id' => 1, 'name' => 'Player One']);
        $user2 = new Entity(['id' => 2, 'name' => 'Player Two']);

        $stat1 = new Entity([
            'user_id' => 1,
            'league_id' => 10,
            'matches_won' => 5,
            'rounds_won' => 15,
            'total_points' => 300,
        ]);
        $stat1->user = $user1;

        $stat2 = new Entity([
            'user_id' => 2,
            'league_id' => 10,
            'matches_won' => 3,
            'rounds_won' => 10,
            'total_points' => 200,
        ]);
        $stat2->user = $user2;

        // Mock query
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['league_id' => 10])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Users'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with([
                'matches_won' => 'DESC',
                'rounds_won' => 'DESC',
                'total_points' => 'DESC',
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$stat1, $stat2]);

        $statsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerStatistics', $statsTable);

        // Mock axeNameService calls
        $axeNameService->expects($this->exactly(2))
            ->method('getDisplayName')
            ->willReturnCallback(function ($userId, $leagueId) {
                return "Display Name for User {$userId}";
            });

        // Act
        $result = $this->service->getLeagueStandings(10, $axeNameService);

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals(1, $result[0]->position);
        $this->assertEquals(2, $result[1]->position);
        $this->assertEquals('Display Name for User 1', $result[0]->user->display_name);
        $this->assertEquals('Display Name for User 2', $result[1]->user->display_name);
    }

    public function testGetTopParticipantsWithoutExclusions(): void
    {
        // Arrange
        /** @var \App\Model\Table\PlayerStatisticsTable&MockObject $statsTable */
        $statsTable = $this->getMockForModel('PlayerStatistics', ['find']);

        $user1 = new Entity(['id' => 1]);
        $user2 = new Entity(['id' => 2]);
        $user3 = new Entity(['id' => 3]);

        $stat1 = new Entity(['user_id' => 1, 'league_id' => 10, 'matches_won' => 5]);
        $stat1->user = $user1;
        $stat2 = new Entity(['user_id' => 2, 'league_id' => 10, 'matches_won' => 4]);
        $stat2->user = $user2;
        $stat3 = new Entity(['user_id' => 3, 'league_id' => 10, 'matches_won' => 3]);
        $stat3->user = $user3;

        // Mock query
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['league_id' => 10])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Users'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with([
                'matches_won' => 'DESC',
                'rounds_won' => 'DESC',
                'total_points' => 'DESC',
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('limit')
            ->with(2)
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$stat1, $stat2]);

        $statsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerStatistics', $statsTable);

        // Act
        $result = $this->service->getTopParticipants(10, 2);

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals(1, $result[0]->seed_position);
        $this->assertEquals(2, $result[1]->seed_position);
    }

    public function testGetTopParticipantsWithExclusions(): void
    {
        // Arrange
        /** @var \App\Model\Table\PlayerStatisticsTable&MockObject $statsTable */
        $statsTable = $this->getMockForModel('PlayerStatistics', ['find']);

        $user2 = new Entity(['id' => 2]);
        $user3 = new Entity(['id' => 3]);

        $stat2 = new Entity(['user_id' => 2, 'league_id' => 10, 'matches_won' => 4]);
        $stat2->user = $user2;
        $stat3 = new Entity(['user_id' => 3, 'league_id' => 10, 'matches_won' => 3]);
        $stat3->user = $user3;

        // Mock query
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->exactly(2))
            ->method('where')
            ->willReturnCallback(function ($conditions) use ($query) {
                // First call: league_id filter
                // Second call: user_id NOT IN filter
                return $query;
            });

        $query->expects($this->once())
            ->method('contain')
            ->with(['Users'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with([
                'matches_won' => 'DESC',
                'rounds_won' => 'DESC',
                'total_points' => 'DESC',
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('limit')
            ->with(2)
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$stat2, $stat3]);

        $statsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerStatistics', $statsTable);

        // Act - exclude user 1
        $result = $this->service->getTopParticipants(10, 2, [1]);

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals(1, $result[0]->seed_position);
        $this->assertEquals(2, $result[1]->seed_position);
    }

    public function testGetPlayerPosition(): void
    {
        // Arrange
        /** @var \App\Model\Table\PlayerStatisticsTable&MockObject $statsTable */
        $statsTable = $this->getMockForModel('PlayerStatistics', ['find']);

        $user1 = new Entity(['id' => 1]);
        $user2 = new Entity(['id' => 2]);
        $user3 = new Entity(['id' => 3]);

        $stat1 = new Entity(['user_id' => 1, 'league_id' => 10, 'matches_won' => 5]);
        $stat1->user = $user1;
        $stat2 = new Entity(['user_id' => 2, 'league_id' => 10, 'matches_won' => 4]);
        $stat2->user = $user2;
        $stat3 = new Entity(['user_id' => 3, 'league_id' => 10, 'matches_won' => 3]);
        $stat3->user = $user3;

        // Mock query
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['league_id' => 10])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Users'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with([
                'matches_won' => 'DESC',
                'rounds_won' => 'DESC',
                'total_points' => 'DESC',
            ])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$stat1, $stat2, $stat3]);

        $statsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerStatistics', $statsTable);

        // Act
        $result = $this->service->getPlayerPosition(10, 2);

        // Assert
        $this->assertEquals(2, $result);
    }

    public function testGetPlayerPositionReturnsNullWhenNotFound(): void
    {
        // Arrange
        /** @var \App\Model\Table\PlayerStatisticsTable&MockObject $statsTable */
        $statsTable = $this->getMockForModel('PlayerStatistics', ['find']);

        $user1 = new Entity(['id' => 1]);
        $stat1 = new Entity(['user_id' => 1, 'league_id' => 10, 'matches_won' => 5]);
        $stat1->user = $user1;

        // Mock query
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['league_id' => 10])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Users'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$stat1]);

        $statsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerStatistics', $statsTable);

        // Act
        $result = $this->service->getPlayerPosition(10, 999);

        // Assert
        $this->assertNull($result);
    }

    public function testHasMinimumParticipantsReturnsTrue(): void
    {
        // Arrange
        /** @var \App\Model\Table\PlayerStatisticsTable&MockObject $statsTable */
        $statsTable = $this->getMockForModel('PlayerStatistics', ['find']);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['league_id' => 10])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('count')
            ->willReturn(15);

        $statsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerStatistics', $statsTable);

        // Act
        $result = $this->service->hasMinimumParticipants(10, 12);

        // Assert
        $this->assertTrue($result);
    }

    public function testHasMinimumParticipantsReturnsFalse(): void
    {
        // Arrange
        /** @var \App\Model\Table\PlayerStatisticsTable&MockObject $statsTable */
        $statsTable = $this->getMockForModel('PlayerStatistics', ['find']);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['league_id' => 10])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('count')
            ->willReturn(8);

        $statsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerStatistics', $statsTable);

        // Act
        $result = $this->service->hasMinimumParticipants(10, 12);

        // Assert
        $this->assertFalse($result);
    }
}
