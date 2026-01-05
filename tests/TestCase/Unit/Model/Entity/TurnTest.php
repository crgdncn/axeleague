<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\Turn;
use Cake\TestSuite\TestCase;

class TurnTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $turn = new Turn([
            'round_id' => 1,
            'player_id' => 1,
            'throw_number' => 1,
            'target_zone' => 'bullseye',
            'is_clutch_attempt' => false,
            'points' => 6,
            'is_corrected' => false,
        ]);

        $this->assertEquals(1, $turn->round_id);
        $this->assertEquals(1, $turn->player_id);
        $this->assertEquals(1, $turn->throw_number);
        $this->assertEquals('bullseye', $turn->target_zone);
        $this->assertFalse($turn->is_clutch_attempt);
        $this->assertEquals(6, $turn->points);
    }

}
