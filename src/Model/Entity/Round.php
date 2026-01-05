<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Round extends Entity
{
    protected array $_accessible = [
        'match_id' => true,
        'round_number' => true,
        'player1_score' => true,
        'player2_score' => true,
        'winner_id' => true,
        'is_tiebreak' => true,
        'players_switched' => true,
        'is_complete' => true,
        'current_version' => true,
        'created' => true,
        'modified' => true,
        'match' => true,
        'winner' => true,
        'throws' => true,
    ];
}
