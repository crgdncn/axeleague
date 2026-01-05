<?php

declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

class Game extends Entity
{
    protected array $_accessible = [
        'league_id' => true,
        'week_id' => true,
        'player1_id' => true,
        'player2_id' => true,
        'arena_id' => true,
        'player1_lane' => true,
        'player2_lane' => true,
        'match_order' => true,
        'priority_order' => true,
        'status' => true,
        'winner_id' => true,
        'player1_rounds_won' => true,
        'player2_rounds_won' => true,
        'forfeit_player_id' => true,
        'locked_by_arena_id' => true,
        'locked_at' => true,
        'notes' => true,
        'is_tournament_match' => true,
        'tournament_bracket_id' => true,
        'requires_tiebreak' => true,
        'created' => true,
        'modified' => true,
        'league' => true,
        'week' => true,
        'player1' => true,
        'player2' => true,
        'arena' => true,
        'winner' => true,
        'rounds' => true,
        'tournament_bracket' => true,
    ];
}
