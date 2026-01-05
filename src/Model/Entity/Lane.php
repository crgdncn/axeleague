<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Lane extends Entity
{
    protected array $_accessible = [
        'arena_id' => true,
        'lane_number' => true,
        'name' => true,
        'is_active' => true,
        'created' => true,
        'modified' => true,
        'arena' => true,
    ];
}
