<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\Week;
use Cake\TestSuite\TestCase;

class WeekTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $week = new Week([
            'league_id' => 1,
            'week_number' => 1,
            'scheduled_date' => '2025-01-15',
            'is_completed' => false,
        ]);

        $this->assertEquals(1, $week->league_id);
        $this->assertEquals(1, $week->week_number);
        $this->assertFalse($week->is_completed);
    }

}
