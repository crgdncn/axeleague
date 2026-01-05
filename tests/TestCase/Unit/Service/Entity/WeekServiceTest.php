<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\WeekService;
use Cake\TestSuite\TestCase;

/**
 * Unit tests for WeekService
 *
 * WeekService primarily handles complex queries with associations
 * These are better tested with integration tests
 */
class WeekServiceTest extends TestCase
{
    private WeekService $service;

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

    public function testGetWeeksByLeagueWithMatches(): void
    {
        // Arrange
        /** @var \App\Model\Table\WeeksTable&MockObject $weeksTable */
        $weeksTable = $this->getMockForModel('Weeks', ['find']);

        $leagueId = 5;
        $week1 = new \Cake\ORM\Entity(['id' => 1, 'week_number' => 1, 'league_id' => $leagueId]);
        $week2 = new \Cake\ORM\Entity(['id' => 2, 'week_number' => 2, 'league_id' => $leagueId]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['league_id' => $leagueId])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('contain')
            ->with(['Matches.Player1', 'Matches.Player2'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with(['week_number' => 'ASC'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$week1, $week2]);

        $weeksTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Weeks', $weeksTable);

        // Act
        $result = $this->service->getWeeksByLeague($leagueId);

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals(1, $result[0]->week_number);
        $this->assertEquals(2, $result[1]->week_number);
    }
}
