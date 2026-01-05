<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\RulesetService;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\ORM\Entity;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Unit tests for RulesetService
 *
 * These tests use mocked tables to test business logic without database overhead.
 * For complex query chains, prefer integration tests.
 */
class RulesetServiceTest extends TestCase
{
    private RulesetService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new RulesetService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    public function testGetRulesetsReturnsOnlyActiveRulesets(): void
    {
        // Arrange
        /** @var \App\Model\Table\RulesetsTable&MockObject $rulesetsTable */
        $rulesetsTable = $this->getMockForModel('Rulesets', ['find']);

        $ruleset1 = new Entity(['id' => 1, 'name' => 'Rules A', 'is_active' => true]);
        $ruleset2 = new Entity(['id' => 2, 'name' => 'Rules B', 'is_active' => true]);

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
            ->willReturn([$ruleset1, $ruleset2]);

        $rulesetsTable->expects($this->once())
            ->method('find')
            ->willReturn($query);

        $this->getTableLocator()->set('Rulesets', $rulesetsTable);

        // Act
        $result = $this->service->getRulesets();

        // Assert
        $this->assertCount(2, $result);
        $this->assertEquals('Rules A', $result[0]->name);
        $this->assertEquals('Rules B', $result[1]->name);
    }

    public function testGetRulesetReturnsRulesetById(): void
    {
        // Arrange - Create mock table
        /** @var \App\Model\Table\RulesetsTable&MockObject $rulesetsTable */
        $rulesetsTable = $this->getMockForModel('Rulesets', ['get']);

        $expectedRuleset = new Entity([
            'id' => 1,
            'name' => 'Standard Rules',
            'bullseye_points' => 6,
        ]);

        // Configure mock behavior
        $rulesetsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($expectedRuleset);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Rulesets', $rulesetsTable);

        // Act - Call the service method
        $result = $this->service->getRuleset(1);

        // Assert
        $this->assertEquals(1, $result->id);
        $this->assertEquals('Standard Rules', $result->name);
    }

    public function testGetRulesetThrowsExceptionForInvalidId(): void
    {
        // Arrange
        /** @var \App\Model\Table\RulesetsTable&MockObject $rulesetsTable */
        $rulesetsTable = $this->getMockForModel('Rulesets', ['get']);

        // Configure mock to throw exception
        $rulesetsTable->expects($this->once())
            ->method('get')
            ->with(99999)
            ->willThrowException(new RecordNotFoundException('Record not found'));

        // Inject the mock into the locator
        $this->getTableLocator()->set('Rulesets', $rulesetsTable);

        // Assert exception is thrown
        $this->expectException(RecordNotFoundException::class);

        // Act
        $this->service->getRuleset(99999);
    }

    public function testCreateRulesetSavesSuccessfully(): void
    {
        // Arrange
        /** @var \App\Model\Table\RulesetsTable&MockObject $rulesetsTable */
        $rulesetsTable = $this->getMockForModel('Rulesets', ['newEntity', 'save']);

        $expectedData = [
            'name' => 'Custom Rules',
            'description' => 'Test description',
            'bullseye_points' => 8,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 4,
            'clutch_inner_points' => 8,
            'allows_line_scoring' => true,
            'black_red_line_points' => 1,
            'red_blue_line_points' => 1,
            'is_active' => true,
        ];

        $entity = new Entity($expectedData);
        $entity->id = 1;

        // Configure mock to create and save entity
        $rulesetsTable->expects($this->once())
            ->method('newEntity')
            ->with($expectedData)
            ->willReturn($entity);

        $rulesetsTable->expects($this->once())
            ->method('save')
            ->with($entity)
            ->willReturn($entity);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Rulesets', $rulesetsTable);

        // Act - call with explicit parameters
        $result = $this->service->createRuleset(
            name: 'Custom Rules',
            description: 'Test description',
            bullseyePoints: 8,
            middleRingPoints: 4,
            outerRingPoints: 2,
            clutchOuterPoints: 4,
            clutchInnerPoints: 8,
            allowsLineScoring: true,
            blackRedLinePoints: 1,
            redBlueLinePoints: 1,
            isActive: true,
        );

        // Assert
        $this->assertEquals(1, $result->id);
        $this->assertEquals('Custom Rules', $result->name);
    }

    public function testCreateRulesetThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\RulesetsTable&MockObject $rulesetsTable */
        $rulesetsTable = $this->getMockForModel('Rulesets', ['newEntity', 'save']);

        $expectedData = [
            'name' => '',
            'description' => null,
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 4,
            'clutch_inner_points' => 8,
            'allows_line_scoring' => false,
            'black_red_line_points' => 0,
            'red_blue_line_points' => 0,
            'is_active' => true,
        ];

        $entity = new Entity($expectedData);

        // Configure mock to simulate save failure
        $rulesetsTable->expects($this->once())
            ->method('newEntity')
            ->with($expectedData)
            ->willReturn($entity);

        $rulesetsTable->expects($this->once())
            ->method('save')
            ->with($entity)
            ->willReturn(false); // Save fails

        // Inject the mock into the locator
        $this->getTableLocator()->set('Rulesets', $rulesetsTable);

        // Assert exception is thrown
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to create ruleset');

        // Act - call with explicit parameters
        $this->service->createRuleset(
            name: '',
            description: null,
            bullseyePoints: 6,
            middleRingPoints: 4,
            outerRingPoints: 2,
            clutchOuterPoints: 4,
            clutchInnerPoints: 8,
            allowsLineScoring: false,
        );
    }

    public function testUpdateRulesetSuccessfully(): void
    {
        // Arrange
        /** @var \App\Model\Table\RulesetsTable&MockObject $rulesetsTable */
        $rulesetsTable = $this->getMockForModel('Rulesets', ['get', 'patchEntity', 'save']);

        $existingEntity = new Entity(['id' => 1, 'name' => 'Old Name']);

        $expectedPatchData = [
            'name' => 'New Name',
            'description' => 'Updated description',
            'bullseye_points' => 7,
            'middle_ring_points' => 5,
            'outer_ring_points' => 3,
            'clutch_outer_points' => 5,
            'clutch_inner_points' => 9,
            'allows_line_scoring' => true,
            'black_red_line_points' => 2,
            'red_blue_line_points' => 2,
            'is_active' => false,
        ];

        // Configure mock to get, patch, and save entity
        $rulesetsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($existingEntity);

        $rulesetsTable->expects($this->once())
            ->method('patchEntity')
            ->with($existingEntity, $expectedPatchData)
            ->willReturn($existingEntity);

        $rulesetsTable->expects($this->once())
            ->method('save')
            ->with($existingEntity)
            ->willReturn($existingEntity);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Rulesets', $rulesetsTable);

        // Act - call with explicit parameters
        $result = $this->service->updateRuleset(
            id: 1,
            name: 'New Name',
            description: 'Updated description',
            bullseyePoints: 7,
            middleRingPoints: 5,
            outerRingPoints: 3,
            clutchOuterPoints: 5,
            clutchInnerPoints: 9,
            allowsLineScoring: true,
            blackRedLinePoints: 2,
            redBlueLinePoints: 2,
            isActive: false,
        );

        // Assert
        $this->assertEquals(1, $result->id);
    }

    public function testDeleteRulesetMarksAsInactive(): void
    {
        // Arrange
        /** @var \App\Model\Table\RulesetsTable&MockObject $rulesetsTable */
        $rulesetsTable = $this->getMockForModel('Rulesets', ['get', 'save']);

        $entity = new Entity(['id' => 1, 'is_active' => true]);

        // Configure mock to get entity
        $rulesetsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($entity);

        // Configure mock to verify is_active is set to false
        $rulesetsTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) {
                return $savedEntity->is_active === false;
            }))
            ->willReturn($entity);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Rulesets', $rulesetsTable);

        // Act
        $result = $this->service->disableRuleset(1);

        // Assert
        $this->assertTrue($result);
    }

    public function testUpdateRulesetThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\RulesetsTable&MockObject $rulesetsTable */
        $rulesetsTable = $this->getMockForModel('Rulesets', ['get', 'patchEntity', 'save']);

        $existingEntity = new Entity(['id' => 1, 'name' => 'Old Name']);

        $rulesetsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($existingEntity);

        $rulesetsTable->expects($this->once())
            ->method('patchEntity')
            ->willReturn($existingEntity);

        $rulesetsTable->expects($this->once())
            ->method('save')
            ->with($existingEntity)
            ->willReturn(false);

        $this->getTableLocator()->set('Rulesets', $rulesetsTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to update ruleset');

        // Act - call with explicit parameters
        $this->service->updateRuleset(
            id: 1,
            name: 'New Name',
            description: null,
            bullseyePoints: 6,
            middleRingPoints: 4,
            outerRingPoints: 2,
            clutchOuterPoints: 4,
            clutchInnerPoints: 8,
            allowsLineScoring: false,
        );
    }

    public function testDisableRulesetThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\RulesetsTable&MockObject $rulesetsTable */
        $rulesetsTable = $this->getMockForModel('Rulesets', ['get', 'save']);

        $entity = new Entity(['id' => 1, 'is_active' => true]);

        $rulesetsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($entity);

        $rulesetsTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Rulesets', $rulesetsTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to disable ruleset');

        // Act
        $this->service->disableRuleset(1);
    }

    public function testEnableRulesetMarksAsActive(): void
    {
        // Arrange
        /** @var \App\Model\Table\RulesetsTable&MockObject $rulesetsTable */
        $rulesetsTable = $this->getMockForModel('Rulesets', ['get', 'save']);

        $entity = new Entity(['id' => 1, 'is_active' => false]);

        // Configure mock to get entity
        $rulesetsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($entity);

        // Configure mock to verify is_active is set to true
        $rulesetsTable->expects($this->once())
            ->method('save')
            ->with($this->callback(function ($savedEntity) {
                return $savedEntity->is_active === true;
            }))
            ->willReturn($entity);

        // Inject the mock into the locator
        $this->getTableLocator()->set('Rulesets', $rulesetsTable);

        // Act
        $result = $this->service->enableRuleset(1);

        // Assert
        $this->assertTrue($result);
    }

    public function testEnableRulesetThrowsExceptionOnSaveFailure(): void
    {
        // Arrange
        /** @var \App\Model\Table\RulesetsTable&MockObject $rulesetsTable */
        $rulesetsTable = $this->getMockForModel('Rulesets', ['get', 'save']);

        $entity = new Entity(['id' => 1, 'is_active' => false]);

        $rulesetsTable->expects($this->once())
            ->method('get')
            ->with(1)
            ->willReturn($entity);

        $rulesetsTable->expects($this->once())
            ->method('save')
            ->willReturn(false);

        $this->getTableLocator()->set('Rulesets', $rulesetsTable);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to enable ruleset');

        // Act
        $this->service->enableRuleset(1);
    }
}
