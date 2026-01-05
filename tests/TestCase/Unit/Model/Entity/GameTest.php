<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\Game;
use Cake\TestSuite\TestCase;

class GameTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $game = new Game([
            'league_id' => 1,
            'week_id' => 1,
            'player1_id' => 1,
            'player2_id' => 2,
            'match_order' => 1,
            'status' => 'scheduled',
            'player1_rounds_won' => 0,
            'player2_rounds_won' => 0,
        ]);

        $this->assertEquals(1, $game->league_id);
        $this->assertEquals(1, $game->week_id);
        $this->assertEquals(1, $game->player1_id);
        $this->assertEquals(2, $game->player2_id);
        $this->assertEquals('scheduled', $game->status);
    }

}
