<?php

declare(strict_types=1);

namespace App\Test\TestCase\Integration\Service\Entity;

use App\Service\Entity\RulesetService;
use App\Test\Fixture\RulesetsFixture;
use App\Test\Fixture\UsersFixture;
use App\Test\TestCase\Integration\IntegrationTestCase;

/**
 * note: RuelsetsFixture has 3 active ruelsets and 1 inactive ruleset
 */
class RulesetServiceTest extends IntegrationTestCase
{
    protected array $fixtures = [
        RulesetsFixture::class,
        UsersFixture::class,
    ];

    protected RulesetService $service;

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
        // Arrange - Fixture has 3 active rulesets

        // Act
        $rulesets = $this->service->getRulesets();

        // Assert
        $this->assertIsArray($rulesets);
        $this->assertCount(3, $rulesets);
        foreach ($rulesets as $r) {
            $this->assertTrue($r->is_active);
        }
    }

    public function testGetRulesetReturnsRulesetById(): void
    {
        // Arrange - Use ruleset from fixture
        $rulesetId = 1;

        // Act
        $ruleset = $this->service->getRuleset($rulesetId);

        // Assert
        $this->assertEquals($rulesetId, $ruleset->id);
        $this->assertNotNull($ruleset->name);
    }

    public function testGetRulesetThrowsExceptionForInvalidId(): void
    {
        // Assert
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->getRuleset(99999);
    }

    public function testCreateRulesetSuccessfully(): void
    {
        // Act - call with explicit parameters
        $ruleset = $this->service->createRuleset(
            name: 'Custom Rules',
            description: 'Test ruleset',
            bullseyePoints: 8,
            middleRingPoints: 5,
            outerRingPoints: 3,
            clutchOuterPoints: 6,
            clutchInnerPoints: 9,
            allowsLineScoring: true,
            blackRedLinePoints: 4,
            redBlueLinePoints: 2,
            isActive: true,
        );

        // Assert
        $this->assertNotNull($ruleset->id);
        $this->assertEquals('Custom Rules', $ruleset->name);
        $this->assertEquals(8, $ruleset->bullseye_points);
        $this->assertTrue($ruleset->is_active);
    }

    public function testCreateRulesetThrowsExceptionOnInvalidData(): void
    {
        // Assert
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Failed to create ruleset');

        // Act - call with invalid data (empty name)
        $this->service->createRuleset(
            name: '', // Invalid - empty name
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
        $rulesetId = 1;

        // Act - call with explicit parameters
        $ruleset = $this->service->updateRuleset(
            id: $rulesetId,
            name: 'Updated Rules',
            description: 'Updated description',
            bullseyePoints: 10,
            middleRingPoints: 4,
            outerRingPoints: 2,
            clutchOuterPoints: 4,
            clutchInnerPoints: 8,
            allowsLineScoring: true,
        );

        // Assert
        $this->assertEquals($rulesetId, $ruleset->id);
        $this->assertEquals('Updated Rules', $ruleset->name);
        $this->assertEquals(10, $ruleset->bullseye_points);
    }

    public function testUpdateRulesetThrowsExceptionForInvalidId(): void
    {
        // Assert
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->updateRuleset(
            id: 99999,
            name: 'Updated',
            description: null,
            bullseyePoints: 6,
            middleRingPoints: 4,
            outerRingPoints: 2,
            clutchOuterPoints: 4,
            clutchInnerPoints: 8,
            allowsLineScoring: false,
        );
    }

    public function testDisableRulesetMarksAsInactive(): void
    {
        // Arrange
        $rulesetId = 1;
        $rulesetsTable = $this->getTableLocator()->get('Rulesets');
        $beforeRuleset = $rulesetsTable->get($rulesetId);
        $this->assertTrue($beforeRuleset->is_active);

        // Act
        $result = $this->service->disableRuleset($rulesetId);

        // Assert
        $this->assertTrue($result);
        $afterRuleset = $rulesetsTable->get($rulesetId);
        $this->assertFalse($afterRuleset->is_active);
    }

    public function testDeleteRulesetThrowsExceptionForInvalidId(): void
    {
        // Assert
        $this->expectException(\Cake\Datasource\Exception\RecordNotFoundException::class);

        // Act
        $this->service->disableRuleset(99999);
    }
}
