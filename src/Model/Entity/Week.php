<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Week extends Entity
{
    protected array $_accessible = [
        'league_id' => true,
        'week_number' => true,
        'scheduled_date' => true,
        'is_completed' => true,
        'is_week_off' => true,
        'week_off_reason' => true,
        'created' => true,
        'modified' => true,
        'league' => true,
        'matches' => true,
    ];
}
