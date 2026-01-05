<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class ScoringDevice extends Entity
{
    protected array $_accessible = [
        'device_name' => true,
        'device_token' => true,
        'lane_id' => true,
        'is_active' => true,
        'is_in_scoring_mode' => true,
        'authenticated_by' => true,
        'authenticated_at' => true,
        'last_used_at' => true,
        'created' => true,
        'modified' => true,
        'lane' => true,
    ];

    protected array $_hidden = [
        'device_token',
    ];
}
