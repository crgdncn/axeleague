<?php

declare(strict_types=1);

namespace App\Test\Fixture;

class BlackoutDatesFixture extends TestFixture
{
    public function init(): void
    {
        $this->records = [
            [
                'name' => 'Christmas Week',
                'description' => 'Holiday closure for Christmas',
                'start_date' => '2025-12-23',
                'end_date' => '2025-12-27',
                'is_active' => true,
                'created' => '2025-01-01 00:00:00',
                'modified' => '2025-01-01 00:00:00',
            ],
            [
                'name' => 'New Year',
                'description' => 'New Year holiday',
                'start_date' => '2025-12-31',
                'end_date' => '2026-01-02',
                'is_active' => true,
                'created' => '2025-01-01 00:00:00',
                'modified' => '2025-01-01 00:00:00',
            ],
            [
                'name' => 'Inactive Blackout',
                'description' => 'This blackout is inactive',
                'start_date' => '2025-06-01',
                'end_date' => '2025-06-07',
                'is_active' => false,
                'created' => '2025-01-01 00:00:00',
                'modified' => '2025-01-01 00:00:00',
            ],
        ];
        parent::init();
    }
}
