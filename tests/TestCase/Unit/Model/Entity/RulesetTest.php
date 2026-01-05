<?php

declare(strict_types=1);

namespace App\Test\TestCase\Unit\Model\Entity;

use App\Model\Entity\Ruleset;
use Cake\TestSuite\TestCase;

class RulesetTest extends TestCase
{
    public function testAccessibleFields(): void
    {
        $ruleset = new Ruleset([
            'name' => 'Standard Rules',
            'description' => 'Standard tournament rules',
            'bullseye_points' => 6,
            'middle_ring_points' => 4,
            'outer_ring_points' => 2,
            'clutch_outer_points' => 7,
            'clutch_inner_points' => 10,
            'allows_line_scoring' => true,
            'is_active' => true,
        ]);

        $this->assertEquals('Standard Rules', $ruleset->name);
        $this->assertEquals(6, $ruleset->bullseye_points);
        $this->assertEquals(4, $ruleset->middle_ring_points);
        $this->assertEquals(2, $ruleset->outer_ring_points);
        $this->assertTrue($ruleset->allows_line_scoring);
        $this->assertTrue($ruleset->is_active);
    }

}
