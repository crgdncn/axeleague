<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class TournamentParticipant extends Entity
{
    protected array $_accessible = [
        'tournament_id' => true,
        'user_id' => true,
        'seed_position' => true,
        'is_absent' => true,
        'marked_absent_by' => true,
        'marked_absent_at' => true,
        'final_placement' => true,
        'created' => true,
        'modified' => true,
        'tournament' => true,
        'user' => true,
        'marked_absent_by_user' => true,
    ];
}
