<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\Round;
use Cake\TestSuite\TestCase;

class RoundTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $round = new Round([
            'match_id' => 1,
            'round_number' => 1,
            'player1_score' => 0,
            'player2_score' => 0,
            'is_tiebreak' => false,
            'is_complete' => false,
            'current_version' => 1,
        ]);

        $this->assertEquals(1, $round->match_id);
        $this->assertEquals(1, $round->round_number);
        $this->assertEquals(0, $round->player1_score);
        $this->assertEquals(0, $round->player2_score);
        $this->assertFalse($round->is_tiebreak);
        $this->assertFalse($round->is_complete);
    }

}
