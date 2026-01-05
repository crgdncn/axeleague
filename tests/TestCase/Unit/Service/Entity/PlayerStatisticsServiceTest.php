<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\PlayerStatisticsService;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for PlayerStatisticsService
 */
class PlayerStatisticsServiceTest extends TestCase
{
    private PlayerStatisticsService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new PlayerStatisticsService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testPlayerCanViewOwnStatistics(): void
    {
        // Arrange
        /** @var \App\Model\Table\PlayerStatisticsTable&MockObject $statsTable */
        $statsTable = $this->getMockForModel('PlayerStatistics', ['find']);

        $playerId = 5;
        $user = (object) ['id' => $playerId, 'role' => 'player'];

        $stat1 = new \Cake\ORM\Entity(['id' => 1, 'user_id' => $playerId, 'league_id' => 1]);
        $stat2 = new \Cake\ORM\Entity(['id' => 2, 'user_id' => $playerId, 'league_id' => 2]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['user_id' => $playerId])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$stat1, $stat2]);

        $statsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerStatistics', $statsTable);

        // Act
        $result = $this->service->getPlayerStatistics($playerId, null, $user);

        // Assert
        $this->assertCount(2, $result);
    }

    public function testAdminCanViewOtherPlayerStatistics(): void
    {
        // Arrange
        /** @var \App\Model\Table\PlayerStatisticsTable&MockObject $statsTable */
        $statsTable = $this->getMockForModel('PlayerStatistics', ['find']);

        $playerId = 10;
        $admin = (object) ['id' => 1, 'role' => 'admin'];

        $stat1 = new \Cake\ORM\Entity(['id' => 1, 'user_id' => $playerId]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['user_id' => $playerId])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$stat1]);

        $statsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerStatistics', $statsTable);

        // Act
        $result = $this->service->getPlayerStatistics($playerId, null, $admin);

        // Assert
        $this->assertCount(1, $result);
    }

    public function testNonAdminCannotViewOtherPlayerStatistics(): void
    {
        // Arrange
        $playerId = 10;
        $user = (object) ['id' => 5, 'role' => 'player'];

        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Forbidden');

        // Act
        $this->service->getPlayerStatistics($playerId, null, $user);
    }

    public function testGetPlayerStatisticsWithLeagueFilter(): void
    {
        // Arrange
        /** @var \App\Model\Table\PlayerStatisticsTable&MockObject $statsTable */
        $statsTable = $this->getMockForModel('PlayerStatistics', ['find']);

        $playerId = 5;
        $leagueId = 3;
        $admin = (object) ['id' => 1, 'role' => 'admin'];

        $stat1 = new \Cake\ORM\Entity(['id' => 1, 'user_id' => $playerId, 'league_id' => $leagueId]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->exactly(2))
            ->method('where')
            ->willReturnCallback(function ($condition) use ($query, $playerId, $leagueId) {
                static $callCount = 0;
                $callCount++;

                if ($callCount === 1) {
                    $this->assertEquals(['user_id' => $playerId], $condition);
                } elseif ($callCount === 2) {
                    $this->assertEquals(['league_id' => $leagueId], $condition);
                }

                return $query;
            });

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$stat1]);

        $statsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('PlayerStatistics', $statsTable);

        // Act
        $result = $this->service->getPlayerStatistics($playerId, $leagueId, $admin);

        // Assert
        $this->assertCount(1, $result);
    }
}
