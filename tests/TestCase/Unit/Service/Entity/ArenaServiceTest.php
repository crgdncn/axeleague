<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\ArenaService;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Unit tests for ArenaService
 */
class ArenaServiceTest extends TestCase
{
    private ArenaService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new ArenaService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetArenasReturnsOnlyActiveArenas(): void
    {
        // Arrange
        /** @var \App\Model\Table\ArenasTable&MockObject $arenasTable */
        $arenasTable = $this->getMockForModel('Arenas', ['find']);

        $arena1 = new Entity(['id' => 1, 'name' => 'Arena A', 'is_active' => true]);
        $arena2 = new Entity(['id' => 2, 'name' => 'Arena B', 'is_active' => true]);

        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with(['is_active' => true])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with(['name' => 'ASC'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$arena1, $arena2]);

        $arenasTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Arenas', $arenasTable);

        // Act
        $result = $this->service->getArenas();

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals('Arena A', $result[0]->name);
        $this->assertEquals('Arena B', $result[1]->name);
    }

    public function testGetArenaReturnsArenaById(): void
    {
        // Arrange
        /** @var \App\Model\Table\ArenasTable&MockObject $arenasTable */
        $arenasTable = $this->getMockForModel('Arenas', ['get']);

        $expectedArena = new Entity([
            'id' => 1,
            'name' => 'Test Arena',
            'is_active' => true,
        ]);

        // Configure mock behavior
        $arenasTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($expectedArena);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Arenas', $arenasTable);

        // Act
        $result = $this->service->getArena(1);

        // Assert
        $this->assertEquals(1, $result->id);
        $this->assertEquals('Test Arena', $result->name);
    }

    public function testGetArenaThrowsExceptionForInvalidId(): void
    {
        // Arrange
        /** @var \App\Model\Table\ArenasTable&MockObject $arenasTable */
        $arenasTable = $this->getMockForModel('Arenas', ['get']);

        // Configure mock to throw exception
        $arenasTable->expects($this->once())
            ->method('get')
            ->with(99999)
            ->willThrowException(new RecordNotFoundException('Record not found'));

        // Inject the mock into the locator
        $this->getTableLocator()->set('Arenas', $arenasTable);

        // Assert exception is thrown
        $this->expectException(RecordNotFoundException::class);

        // Act
        $this->service->getArena(99999);
    }
}
