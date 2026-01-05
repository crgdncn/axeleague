<?php

declare(strict_types=1);

use Migrations\AbstractSeed;

class ScoringDevicesSeed extends AbstractSeed
{
    public function run(): void
    {
        $data = [
            [
                'device_name' => 'Scoring Tablet 1',
                'device_token' => 'default-device-token-001',
                'lane_id' => null,
                'is_active' => true,
                'is_in_scoring_mode' => false,
                'authenticated_by' => null,
                'authenticated_at' => null,
                'last_used_at' => null,
                'created' => date('Y-m-d H:i:s'),
                'modified' => date('Y-m-d H:i:s'),
            ],
            [
                'device_name' => 'Scoring Tablet 2',
                'device_token' => 'default-device-token-002',
                'lane_id' => null,
                'is_active' => true,
                'is_in_scoring_mode' => false,
                'authenticated_by' => null,
                'authenticated_at' => null,
                'last_used_at' => null,
                'created' => date('Y-m-d H:i:s'),
                'modified' => date('Y-m-d H:i:s'),
            ],
        ];

        $table = $this->table('scoring_devices');
        $table->insert($data)->save();
    }
}
