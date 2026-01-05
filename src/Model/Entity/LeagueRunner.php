<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class LeagueRunner extends Entity
{
    protected array $_accessible = [
        'user_id' => true,
        'league_id' => true,
        'assigned_at' => true,
        'created' => true,
        'modified' => true,
        'user' => true,
        'league' => true,
    ];
}
