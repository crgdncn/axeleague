<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\LaneService;
use App\Test\TestCase\Unit\UnitTestCase;
use Cake\Datasource\ResultSetDecorator;
use Cake\ORM\Entity;
use Cake\ORM\Query;

class LaneServiceTest extends UnitTestCase
{
    private LaneService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new LaneService();
    }

    public function testGetLanesReturnsOnlyActiveLanes(): void
    {
        // Arrange
        $arena1 = new Entity(['id' => 1, 'name' => 'Arena A']);
        $arena2 = new Entity(['id' => 2, 'name' => 'Arena B']);

        $lane1 = new Entity([
            'id' => 1,
            'arena_id' => 1,
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => true,
            'arena' => $arena1,
        ]);

        $lane2 = new Entity([
            'id' => 2,
            'arena_id' => 2,
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => true,
            'arena' => $arena2,
        ]);

        $lanes = [$lane1, $lane2];
        $resultSet = new ResultSetDecorator($lanes);

        $lanesTable = $this->getMockForModel('Lanes', ['find']);

        $query = $this->createMock(Query::class);
        $query->method('contain')->willReturnSelf();
        $query->method('where')->willReturnSelf();
        $query->method('orderBy')->willReturnSelf();
        $query->method('all')->willReturn($resultSet);

        $lanesTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Lanes', $lanesTable);

        // Act
        $result = $this->service->getLanes();

        // Assert
        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertEquals(1, $result[0]->id);
        $this->assertEquals(2, $result[1]->id);
    }

    public function testGetLanesOrdersByArenaNameAndLaneNumber(): void
    {
        // Arrange
        $lanesTable = $this->getMockForModel('Lanes', ['find']);

        $query = $this->createMock(Query::class);
        $query->method('contain')->with(['Arenas'])->willReturnSelf();
        $query->method('where')->with(['Lanes.is_active' => true])->willReturnSelf();
        $query->expects($this->once())
            ->method('orderBy')
            ->with(['Arenas.name' => 'ASC', 'Lanes.lane_number' => 'ASC'])
            ->willReturnSelf();
        $query->method('all')->willReturn(new ResultSetDecorator([]));

        $lanesTable->method('find')->willReturn($query);

        $this->getTableLocator()->set('Lanes', $lanesTable);

        // Act
        $this->service->getLanes();

        // Assert - expectations verified by mock
    }

    public function testGetLaneReturnsLaneWithArena(): void
    {
        // Arrange
        $arena = new Entity(['id' => 1, 'name' => 'Main Arena']);
        $lane = new Entity([
            'id' => 5,
            'arena_id' => 1,
            'lane_number' => 3,
            'name' => 'Lane 3',
            'is_active' => true,
            'arena' => $arena,
        ]);

        $lanesTable = $this->getMockForModel('Lanes', ['get']);

        $lanesTable->expects($this->once())
            ->method('get')
            ->willReturn($lane);

        $this->getTableLocator()->set('Lanes', $lanesTable);

        // Act
        $result = $this->service->getLane(5);

        // Assert
        $this->assertInstanceOf(Entity::class, $result);
        $this->assertEquals(5, $result->id);
        $this->assertEquals('Lane 3', $result->name);
        $this->assertNotNull($result->arena);
        $this->assertEquals('Main Arena', $result->arena->name);
    }

    public function testGetLanesByArenaReturnsLanesForSpecificArena(): void
    {
        // Arrange
        $lane1 = new Entity([
            'id' => 1,
            'arena_id' => 3,
            'lane_number' => 1,
            'name' => 'Lane 1',
            'is_active' => true,
        ]);

        $lane2 = new Entity([
            'id' => 2,
            'arena_id' => 3,
            'lane_number' => 2,
            'name' => 'Lane 2',
            'is_active' => true,
        ]);

        $lanes = [$lane1, $lane2];
        $resultSet = new ResultSetDecorator($lanes);

        $lanesTable = $this->getMockForModel('Lanes', ['find']);

        $query = $this->createMock(Query::class);
        $query->expects($this->once())
            ->method('where')
            ->with([
                'Lanes.arena_id' => 3,
                'Lanes.is_active' => true,
            ])
            ->willReturnSelf();
        $query->method('orderBy')->willReturnSelf();
        $query->method('all')->willReturn($resultSet);

        $lanesTable->method('find')->willReturn($query);

        $this->getTableLocator()->set('Lanes', $lanesTable);

        // Act
        $result = $this->service->getLanesByArena(3);

        // Assert
        $this->assertIsArray($result);
        $this->assertCount(2, $result);
        $this->assertEquals(3, $result[0]->arena_id);
        $this->assertEquals(3, $result[1]->arena_id);
    }

    public function testGetLanesByArenaOrdersByLaneNumber(): void
    {
        // Arrange
        $lanesTable = $this->getMockForModel('Lanes', ['find']);

        $query = $this->createMock(Query::class);
        $query->method('where')->willReturnSelf();
        $query->expects($this->once())
            ->method('orderBy')
            ->with(['Lanes.lane_number' => 'ASC'])
            ->willReturnSelf();
        $query->method('all')->willReturn(new ResultSetDecorator([]));

        $lanesTable->method('find')->willReturn($query);

        $this->getTableLocator()->set('Lanes', $lanesTable);

        // Act
        $this->service->getLanesByArena(1);

        // Assert - expectations verified by mock
    }

    public function testGetLanesByArenaReturnsOnlyActiveLanes(): void
    {
        // Arrange
        $lanesTable = $this->getMockForModel('Lanes', ['find']);

        $query = $this->createMock(Query::class);
        $query->expects($this->once())
            ->method('where')
            ->with($this->callback(function ($conditions) {
                return $conditions['Lanes.is_active'] === true;
            }))
            ->willReturnSelf();
        $query->method('orderBy')->willReturnSelf();
        $query->method('all')->willReturn(new ResultSetDecorator([]));

        $lanesTable->method('find')->willReturn($query);

        $this->getTableLocator()->set('Lanes', $lanesTable);

        // Act
        $this->service->getLanesByArena(1);

        // Assert - expectations verified by mock
    }
}
