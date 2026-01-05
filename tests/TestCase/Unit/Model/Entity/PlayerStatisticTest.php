<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\PlayerStatistic;
use Cake\TestSuite\TestCase;

class PlayerStatisticTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $stat = new PlayerStatistic([
            'user_id' => 1,
            'league_id' => 1,
            'total_matches' => 10,
            'matches_won' => 6,
            'total_rounds' => 30,
            'rounds_won' => 18,
            'total_throws' => 180,
            'total_points' => 540,
            'bullseyes' => 20,
            'middle_hits' => 60,
            'outer_hits' => 80,
        ]);

        $this->assertEquals(1, $stat->user_id);
        $this->assertEquals(1, $stat->league_id);
        $this->assertEquals(10, $stat->total_matches);
        $this->assertEquals(6, $stat->matches_won);
        $this->assertEquals(540, $stat->total_points);
    }

}
