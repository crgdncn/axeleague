<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class DayLane extends Entity
{
    protected array $_accessible = [
        'league_id' => true,
        'week_id' => true,
        'lane_id' => true,
        'is_active' => true,
        'added_at' => true,
        'created' => true,
        'modified' => true,
        'league' => true,
        'week' => true,
        'lane' => true,
    ];
}
