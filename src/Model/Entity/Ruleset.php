<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Ruleset extends Entity
{
    protected array $_accessible = [
        'name' => true,
        'description' => true,
        'bullseye_points' => true,
        'middle_ring_points' => true,
        'outer_ring_points' => true,
        'clutch_outer_points' => true,
        'clutch_inner_points' => true,
        'allows_line_scoring' => true,
        'black_red_line_points' => true,
        'red_blue_line_points' => true,
        'is_active' => true,
        'created' => true,
        'modified' => true,
    ];
}
