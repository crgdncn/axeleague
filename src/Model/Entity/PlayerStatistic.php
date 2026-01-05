<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class PlayerStatistic extends Entity
{
    protected array $_accessible = [
        'user_id' => true,
        'league_id' => true,
        'total_matches' => true,
        'matches_won' => true,
        'total_rounds' => true,
        'rounds_won' => true,
        'total_throws' => true,
        'total_points' => true,
        'bullseyes' => true,
        'middle_hits' => true,
        'outer_hits' => true,
        'clutch_attempts' => true,
        'clutch_hits' => true,
        'clutch_misses' => true,
        'drops' => true,
        'faults' => true,
        'avg_score_per_throw' => true,
        'avg_score_per_round' => true,
        'avg_score_per_match' => true,
        'created' => true,
        'modified' => true,
        'user' => true,
        'league' => true,
    ];
}
