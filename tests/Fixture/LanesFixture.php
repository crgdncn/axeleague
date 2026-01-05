<?php

declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

class LanesFixture extends TestFixture
{
    public function init(): void
    {
        $this->records = [
            [
                'arena_id' => 1,
                'lane_number' => 1,
                'name' => 'Arena 1 - Lane 1',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'arena_id' => 1,
                'lane_number' => 2,
                'name' => 'Arena 1 - Lane 2',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'arena_id' => 2,
                'lane_number' => 1,
                'name' => 'Arena 2 - Lane 1',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'arena_id' => 2,
                'lane_number' => 2,
                'name' => 'Arena 2 - Lane 2',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'arena_id' => 3,
                'lane_number' => 1,
                'name' => 'Arena 3 - Lane 1',
                'is_active' => false,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'arena_id' => 3,
                'lane_number' => 2,
                'name' => 'Arena 3 - Lane 2',
                'is_active' => false,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
        ];
        parent::init();
    }
}
