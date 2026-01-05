<?php

declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

class ArenasFixture extends TestFixture
{
    public function init(): void
    {
        $this->records = [
            [
                'name' => 'Arena 1',
                'location' => 'Durham',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'name' => 'Arena 2',
                'location' => 'Durham',
                'is_active' => true,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
            [
                'name' => 'Arena 3',
                'location' => 'Durham',
                'is_active' => false,
                'created' => '2024-01-01 00:00:00',
                'modified' => '2024-01-01 00:00:00',
            ],
        ];
        parent::init();
    }
}
