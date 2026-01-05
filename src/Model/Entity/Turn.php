<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Turn extends Entity
{
    protected array $_accessible = [
        'round_id' => true,
        'player_id' => true,
        'throw_number' => true,
        'target_zone' => true,
        'is_clutch_attempt' => true,
        'points' => true,
        'is_corrected' => true,
        'corrected_by' => true,
        'corrected_at' => true,
        'original_target_zone' => true,
        'original_points' => true,
        'created' => true,
        'modified' => true,
        'round' => true,
        'player' => true,
    ];
}
