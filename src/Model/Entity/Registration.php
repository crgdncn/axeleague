<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Registration extends Entity
{
    protected array $_accessible = [
        'user_id' => true,
        'league_id' => true,
        'status' => true,
        'amount' => true,
        'registration_date' => true,
        'approved_date' => true,
        'created' => true,
        'modified' => true,
        'user' => true,
        'league' => true,
    ];
}
