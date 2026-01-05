<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Service\Entity;

use App\Service\Entity\BracketService;
use Cake\TestSuite\TestCase;
use ReflectionClass;

/**
 * Unit tests for BracketService
 *
 * Tests the bracket generation logic in isolation using reflection
 * Integration tests verify database operations and full bracket generation
 */
class BracketServiceTest extends TestCase
{
    private BracketService $service;

    public function setUp(): void
    {
        parent::setUp();
        $this->service = new BracketService();
    }

    public function tearDown(): void
    {
        unset($this->service);
        parent::tearDown();
    }

    // ========== calculateBracketStructure Tests ==========

    public function testCalculateBracketStructureFor16Participants(): void
    {
        // Act
        $structure = $this->invokeCalculateBracketStructure(16);

        // Assert
        $this->assertEquals(16, $structure['participant_count']);
        $this->assertEquals(16, $structure['bracket_size']);
        $this->assertEquals(0, $structure['bye_count']);
        $this->assertEquals(4, $structure['winners_rounds']); // 16 -> 8 -> 4 -> 2 -> 1
        $this->assertEquals(7, $structure['losers_rounds']); // (4 * 2) - 1
    }

    public function testCalculateBracketStructureFor12Participants(): void
    {
        // Act
        $structure = $this->invokeCalculateBracketStructure(12);

        // Assert
        $this->assertEquals(12, $structure['participant_count']);
        $this->assertEquals(16, $structure['bracket_size']); // Next power of 2
        $this->assertEquals(4, $structure['bye_count']); // 16 - 12 = 4 byes
        $this->assertEquals(4, $structure['winners_rounds']);
        $this->assertEquals(7, $structure['losers_rounds']);
    }

    public function testCalculateBracketStructureFor8Participants(): void
    {
        // Act
        $structure = $this->invokeCalculateBracketStructure(8);

        // Assert
        $this->assertEquals(8, $structure['participant_count']);
        $this->assertEquals(8, $structure['bracket_size']);
        $this->assertEquals(0, $structure['bye_count']);
        $this->assertEquals(3, $structure['winners_rounds']); // 8 -> 4 -> 2 -> 1
        $this->assertEquals(5, $structure['losers_rounds']); // (3 * 2) - 1
    }

    public function testCalculateBracketStructureFor5Participants(): void
    {
        // Act
        $structure = $this->invokeCalculateBracketStructure(5);

        // Assert
        $this->assertEquals(5, $structure['participant_count']);
        $this->assertEquals(8, $structure['bracket_size']); // Next power of 2
        $this->assertEquals(3, $structure['bye_count']); // 8 - 5 = 3 byes
        $this->assertEquals(3, $structure['winners_rounds']);
        $this->assertEquals(5, $structure['losers_rounds']);
    }

    public function testCalculateBracketStructureFor32Participants(): void
    {
        // Act
        $structure = $this->invokeCalculateBracketStructure(32);

        // Assert
        $this->assertEquals(32, $structure['participant_count']);
        $this->assertEquals(32, $structure['bracket_size']);
        $this->assertEquals(0, $structure['bye_count']);
        $this->assertEquals(5, $structure['winners_rounds']); // 32 -> 16 -> 8 -> 4 -> 2 -> 1
        $this->assertEquals(9, $structure['losers_rounds']); // (5 * 2) - 1
    }

    // ========== seedParticipants Tests ==========

    public function testSeedParticipantsFor8Players(): void
    {
        // Arrange
        $participants = $this->createMockParticipants(8);

        // Act
        $pairs = $this->invokeSeedParticipants($participants, 8);

        // Assert
        $this->assertCount(4, $pairs); // 8 participants = 4 matches

        // Verify standard seeding: 1v8, 2v7, 3v6, 4v5
        $this->assertEquals(1, $pairs[0]['participant1']->seed_position);
        $this->assertEquals(8, $pairs[0]['participant2']->seed_position);
        $this->assertFalse($pairs[0]['is_bye']);

        $this->assertEquals(2, $pairs[1]['participant1']->seed_position);
        $this->assertEquals(7, $pairs[1]['participant2']->seed_position);
        $this->assertFalse($pairs[1]['is_bye']);

        $this->assertEquals(3, $pairs[2]['participant1']->seed_position);
        $this->assertEquals(6, $pairs[2]['participant2']->seed_position);
        $this->assertFalse($pairs[2]['is_bye']);

        $this->assertEquals(4, $pairs[3]['participant1']->seed_position);
        $this->assertEquals(5, $pairs[3]['participant2']->seed_position);
        $this->assertFalse($pairs[3]['is_bye']);
    }

    public function testSeedParticipantsFor16Players(): void
    {
        // Arrange
        $participants = $this->createMockParticipants(16);

        // Act
        $pairs = $this->invokeSeedParticipants($participants, 16);

        // Assert
        $this->assertCount(8, $pairs); // 16 participants = 8 matches

        // Verify first and last matchups
        $this->assertEquals(1, $pairs[0]['participant1']->seed_position);
        $this->assertEquals(16, $pairs[0]['participant2']->seed_position);

        $this->assertEquals(8, $pairs[7]['participant1']->seed_position);
        $this->assertEquals(9, $pairs[7]['participant2']->seed_position);
    }

    public function testSeedParticipantsHandlesByes(): void
    {
        // Arrange - Only 5 participants, bracket size 8
        $participants = $this->createMockParticipants(5);

        // Act
        $pairs = $this->invokeSeedParticipants($participants, 8);

        // Assert
        $this->assertCount(4, $pairs); // Bracket size 8 = 4 first-round matches

        // First matchup: 1 vs 8 (8 doesn't exist, should be bye)
        $this->assertEquals(1, $pairs[0]['participant1']->seed_position);
        $this->assertNull($pairs[0]['participant2']);
        $this->assertTrue($pairs[0]['is_bye']);

        // Second matchup: 2 vs 7 (7 doesn't exist, should be bye)
        $this->assertEquals(2, $pairs[1]['participant1']->seed_position);
        $this->assertNull($pairs[1]['participant2']);
        $this->assertTrue($pairs[1]['is_bye']);

        // Third matchup: 3 vs 6 (6 doesn't exist, should be bye)
        $this->assertEquals(3, $pairs[2]['participant1']->seed_position);
        $this->assertNull($pairs[2]['participant2']);
        $this->assertTrue($pairs[2]['is_bye']);

        // Fourth matchup: 4 vs 5 (both exist, regular match)
        $this->assertEquals(4, $pairs[3]['participant1']->seed_position);
        $this->assertEquals(5, $pairs[3]['participant2']->seed_position);
        $this->assertFalse($pairs[3]['is_bye']);
    }

    public function testSeedParticipantsWith12Players(): void
    {
        // Arrange - 12 participants, bracket size 16
        $participants = $this->createMockParticipants(12);

        // Act
        $pairs = $this->invokeSeedParticipants($participants, 16);

        // Assert
        $this->assertCount(8, $pairs);

        // Top 4 seeds (1-4) should get byes
        $this->assertTrue($pairs[0]['is_bye']); // 1 vs 16 (16 doesn't exist)
        $this->assertTrue($pairs[1]['is_bye']); // 2 vs 15 (15 doesn't exist)
        $this->assertTrue($pairs[2]['is_bye']); // 3 vs 14 (14 doesn't exist)
        $this->assertTrue($pairs[3]['is_bye']); // 4 vs 13 (13 doesn't exist)

        // Seeds 5-12 should have regular matches
        $this->assertFalse($pairs[4]['is_bye']); // 5 vs 12
        $this->assertEquals(5, $pairs[4]['participant1']->seed_position);
        $this->assertEquals(12, $pairs[4]['participant2']->seed_position);
    }

    // ========== Helper Methods ==========

    /**
     * Helper to invoke protected calculateBracketStructure method
     */
    private function invokeCalculateBracketStructure(int $participantCount): array
    {
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('calculateBracketStructure');
        $method->setAccessible(true);

        return $method->invoke($this->service, $participantCount);
    }

    /**
     * Helper to invoke protected seedParticipants method
     */
    private function invokeSeedParticipants(array $participants, int $bracketSize): array
    {
        $reflection = new ReflectionClass($this->service);
        $method = $reflection->getMethod('seedParticipants');
        $method->setAccessible(true);

        return $method->invoke($this->service, $participants, $bracketSize);
    }

    /**
     * Create mock participants with seed positions
     */
    private function createMockParticipants(int $count): array
    {
        $participants = [];

        for ($i = 1; $i <= $count; $i++) {
            $participant = (object) [
                'id' => $i,
                'user_id' => $i * 10,
                'seed_position' => $i,
            ];
            $participants[] = $participant;
        }

        return $participants;
    }
}
