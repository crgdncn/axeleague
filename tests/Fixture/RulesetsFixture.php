<?php

declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

class RulesetsFixture extends TestFixture
{
    public function init(): void
    {
        $this->records = [
            [
                'name' => 'Standard Rules',
                'bullseye_points' => 6,
                'middle_ring_points' => 4,
                'outer_ring_points' => 2,
                'clutch_inner_points' => 7,
                'clutch_outer_points' => 7,
                'allows_line_scoring' => false,
                'black_red_line_points' => 0,
                'red_blue_line_points' => 0,
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'name' => 'Urban Rules',
                'bullseye_points' => 5,
                'middle_ring_points' => 3,
                'outer_ring_points' => 1,
                'clutch_inner_points' => 7,
                'clutch_outer_points' => 5,
                'allows_line_scoring' => true,
                'black_red_line_points' => 4,
                'red_blue_line_points' => 2,
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'name' => 'Premier Rules',
                'bullseye_points' => 5,
                'middle_ring_points' => 3,
                'outer_ring_points' => 1,
                'clutch_inner_points' => 7,
                'clutch_outer_points' => 5,
                'allows_line_scoring' => false,
                'black_red_line_points' => 0,
                'red_blue_line_points' => 0,
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'name' => 'Alternate Rules',
                'bullseye_points' => 5,
                'middle_ring_points' => 3,
                'outer_ring_points' => 1,
                'clutch_inner_points' => 7,
                'clutch_outer_points' => 5,
                'allows_line_scoring' => false,
                'black_red_line_points' => 0,
                'red_blue_line_points' => 0,
                'is_active' => false,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
        ];
        parent::init();
    }
}
