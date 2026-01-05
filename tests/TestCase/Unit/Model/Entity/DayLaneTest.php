<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\DayLane;
use Cake\TestSuite\TestCase;

class DayLaneTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $dayArena = new DayLane([
            'league_id' => 1,
            'week_id' => 1,
            'lane_id' => 1,
            'is_active' => true,
        ]);

        $this->assertEquals(1, $dayArena->league_id);
        $this->assertEquals(1, $dayArena->week_id);
        $this->assertEquals(1, $dayArena->lane_id);
        $this->assertTrue($dayArena->is_active);
    }

}
