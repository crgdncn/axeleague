<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Tournament extends Entity
{
    protected array $_accessible = [
        'league_id' => true,
        'max_participants' => true,
        'actual_participants' => true,
        'status' => true,
        'starts_at' => true,
        'completed_at' => true,
        'created' => true,
        'modified' => true,
        'league' => true,
        'tournament_participants' => true,
        'tournament_brackets' => true,
    ];
}
