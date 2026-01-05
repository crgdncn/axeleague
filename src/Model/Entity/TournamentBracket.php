<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class TournamentBracket extends Entity
{
    protected array $_accessible = [
        'tournament_id' => true,
        'bracket_type' => true,
        'round_number' => true,
        'match_number' => true,
        'match_id' => true,
        'participant1_id' => true,
        'participant2_id' => true,
        'winner_id' => true,
        'loser_id' => true,
        'is_bye' => true,
        'feeds_to_bracket_id' => true,
        'loser_feeds_to_bracket_id' => true,
        'is_complete' => true,
        'created' => true,
        'modified' => true,
        'tournament' => true,
        'match' => true,
        'participant1' => true,
        'participant2' => true,
        'winner' => true,
        'loser' => true,
        'feeds_to_bracket' => true,
        'loser_feeds_to_bracket' => true,
    ];
}
