<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\RoundService;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Unit tests for RoundService
 */
class RoundServiceTest extends TestCase
{
    private RoundService $service;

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
        /** @var \App\Model\Table\RoundsTable&MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get']);

        $round = new Entity([
            'id' => 1,
            'current_version' => 5,
        ]);

        // Configure mock behavior
        $roundsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($round);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Rounds', $roundsTable);

        // Act
        $result = $this->service->getRoundVersion(1);

        // Assert
        $this->assertEquals(5, $result);
    }

    public function testGetRoundVersionThrowsExceptionForInvalidId(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundsTable&MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get']);

        // Configure mock to throw exception
        $roundsTable->expects($this->once())
            ->method('get')
            ->with(99999)
            ->willThrowException(new RecordNotFoundException('Record not found'));

        // Inject the mock into the locator
        $this->getTableLocator()->set('Rounds', $roundsTable);

        // Assert exception is thrown
        $this->expectException(RecordNotFoundException::class);

        // Act
        $this->service->getRoundVersion(99999);
    }

    public function testGetRoundChangesWithVersionHistory(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundsTable&MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get']);

        /** @var \App\Model\Table\RoundVersionsTable&MockObject $roundVersionsTable */
        $roundVersionsTable = $this->getMockForModel('RoundVersions', ['find']);

        $round = new Entity([
            'id' => 1,
            'current_version' => 5,
        ]);

        $change1 = new Entity(['id' => 1, 'version' => 3, 'change_type' => 'throw_added']);
        $change2 = new Entity(['id' => 2, 'version' => 4, 'change_type' => 'throw_corrected']);

        // Configure round mock
        $roundsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($round);

        // Configure round versions mock
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->with($this->callback(function ($conditions) {
                return $conditions['round_id'] === 1 && isset($conditions['version >']);
            }))
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->with(['version' => 'ASC'])
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([$change1, $change2]);

        $roundVersionsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // Inject the mocks into the locator
        $this->getTableLocator()->set('Rounds', $roundsTable);
        $this->getTableLocator()->set('RoundVersions', $roundVersionsTable);

        // Act
        $result = $this->service->getRoundChanges(1, 2);

        // Assert
        $this->assertTrue($result['has_changes']);
        $this->assertEquals(5, $result['current_version']);
        $this->assertEquals(1, $result['round']->id);
        $this->assertCount(2, $result['changes']);
        $this->assertEquals('throw_added', $result['changes'][0]->change_type);
    }

    public function testGetRoundChangesWithNoChanges(): void
    {
        // Arrange
        /** @var \App\Model\Table\RoundsTable&MockObject $roundsTable */
        $roundsTable = $this->getMockForModel('Rounds', ['get']);

        /** @var \App\Model\Table\RoundVersionsTable&MockObject $roundVersionsTable */
        $roundVersionsTable = $this->getMockForModel('RoundVersions', ['find']);

        $round = new Entity([
            'id' => 1,
            'current_version' => 3,
        ]);

        // Configure round mock
        $roundsTable->expects($this->once())
            ->method('get')
            ->with(1, $this->anything())
            ->willReturn($round);

        // Configure round versions mock - no changes
        $query = $this->getMockBuilder(\Cake\ORM\Query\SelectQuery::class)
            ->disableOriginalConstructor()
            ->getMock();

        $query->expects($this->once())
            ->method('where')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('orderBy')
            ->willReturnSelf();

        $query->expects($this->once())
            ->method('toArray')
            ->willReturn([]);

        $roundVersionsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        // Inject the mocks into the locator
        $this->getTableLocator()->set('Rounds', $roundsTable);
        $this->getTableLocator()->set('RoundVersions', $roundVersionsTable);

        // Act
        $result = $this->service->getRoundChanges(1, 3);

        // Assert
        $this->assertFalse($result['has_changes']);
        $this->assertEquals(3, $result['current_version']);
        $this->assertEmpty($result['changes']);
    }
}
