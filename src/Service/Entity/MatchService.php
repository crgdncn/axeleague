<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

class MatchService
{
    use LocatorAwareTrait;

    public function getMatches(
        ?int $leagueId = null,
        ?int $weekId = null,
    ): array {
        $matchesTable = $this->fetchTable('Matches');

        $query = $matchesTable->find()
            ->contain(['Player1', 'Player2', 'Lanes', 'Leagues', 'Weeks']);

        if ($leagueId) {
            $query->where(['Matches.league_id' => $leagueId]);
        }

        if ($weekId) {
            $query->where(['Matches.week_id' => $weekId]);
        }

        return $query->toArray();
    }

    public function moveMatch(int $matchId, int $newWeekId): object
    {
        $matchesTable = $this->fetchTable('Matches');

        $match = $matchesTable->get($matchId);
        $match->week_id = $newWeekId;

        if (! $matchesTable->save($match)) {
            throw new \RuntimeException('Failed to move match');
        }

        return $match;
    }

    public function forfeitMatch(int $matchId, int $forfeitPlayerId): object
    {
        $matchesTable = $this->fetchTable('Matches');

        $match = $matchesTable->get($matchId);
        $match->status = 'forfeited';
        $match->forfeit_player_id = $forfeitPlayerId;

        // Set winner as the other player
        if ($match->player1_id == $forfeitPlayerId) {
            $match->winner_id = $match->player2_id;
        } else {
            $match->winner_id = $match->player1_id;
        }

        if (! $matchesTable->save($match)) {
            throw new \RuntimeException('Failed to record forfeit');
        }

        return $match;
    }

    public function lockMatch(int $matchId, int $laneId): object
    {
        $matchesTable = $this->fetchTable('Matches');
        $roundsTable = $this->fetchTable('Rounds');

        $match = $matchesTable->get($matchId);

        // Prevent concurrent locking: Check if already locked by a different lane
        if ($match->locked_by_lane_id !== null && $match->locked_by_lane_id !== $laneId) {
            throw new \RuntimeException(
                "Match is already locked by lane {$match->locked_by_lane_id}. "
                . "Cannot lock from lane {$laneId}.",
            );
        }

        $match->locked_by_lane_id = $laneId;
        $match->locked_at = new DateTime();
        $match->status = 'in_progress';

        if (! $matchesTable->save($match)) {
            throw new \RuntimeException('Failed to lock match');
        }

        // Create the first round if it doesn't exist
        $existingRounds = $roundsTable->find()
            ->where(['match_id' => $matchId])
            ->count();

        if ($existingRounds === 0) {
            $round = $roundsTable->newEntity([
                'match_id' => $matchId,
                'round_number' => 1,
                'player1_score' => 0,
                'player2_score' => 0,
                'is_complete' => false,
                'is_tiebreak' => false,
            ]);

            if (! $roundsTable->save($round)) {
                throw new \RuntimeException('Failed to create first round');
            }
        }

        return $match;
    }

    public function unlockMatch(int $matchId): object
    {
        $matchesTable = $this->fetchTable('Matches');

        $match = $matchesTable->get($matchId);

        // Prevent unlocking completed or forfeited matches
        if ($match->status === 'completed' || $match->status === 'forfeited') {
            throw new \RuntimeException(
                "Cannot unlock a {$match->status} match. Use reset if you need to restart the match.",
            );
        }

        $match->locked_by_lane_id = null;
        $match->locked_at = null;

        if (! $matchesTable->save($match)) {
            throw new \RuntimeException('Failed to unlock match');
        }

        return $match;
    }

    /**
     * Reset a match to scheduled status and clear all lock data
     * Use this for complete restart scenarios (e.g., device failure requiring full restart)
     *
     * @param int $matchId Match ID
     * @param bool $clearRounds Whether to delete all rounds and throws (default: false)
     * @return object Updated match entity
     */
    public function resetMatch(int $matchId, bool $clearRounds = false): object
    {
        $matchesTable = $this->fetchTable('Matches');
        $roundsTable = $this->fetchTable('Rounds');

        $match = $matchesTable->get($matchId);

        // Only allow resetting in_progress or completed matches
        if ($match->status === 'scheduled') {
            throw new \RuntimeException('Match is already in scheduled status');
        }

        // Clear lock data
        $match->locked_by_lane_id = null;
        $match->locked_at = null;

        // Reset to scheduled status
        $match->status = 'scheduled';

        // Clear score data
        $match->player1_rounds_won = 0;
        $match->player2_rounds_won = 0;
        $match->winner_id = null;
        $match->forfeit_player_id = null;

        if (! $matchesTable->save($match)) {
            throw new \RuntimeException('Failed to reset match');
        }

        // Optionally clear all rounds and throws
        if ($clearRounds) {
            $rounds = $roundsTable->find()
                ->where(['match_id' => $matchId])
                ->all();

            foreach ($rounds as $round) {
                $roundsTable->delete($round);
            }
        }

        return $match;
    }

    /**
     * Handle tournament match completion and bracket advancement
     *
     * @param int $matchId Match ID
     * @param BracketService $bracketService Bracket service for advancement
     * @return object Updated match entity
     */
    public function completeTournamentMatch(int $matchId, BracketService $bracketService): object
    {
        $matchesTable = $this->fetchTable('Matches');

        $match = $matchesTable->get($matchId, contain: ['TournamentBracket']);

        if (! $match->is_tournament_match) {
            throw new \RuntimeException('Not a tournament match');
        }

        if (! $match->winner_id) {
            throw new \RuntimeException('Match has no winner');
        }

        if (! $match->tournament_bracket_id) {
            throw new \RuntimeException('Match has no associated bracket');
        }

        // Determine loser
        $loserId = $match->player1_id == $match->winner_id
            ? $match->player2_id
            : $match->player1_id;

        // Get the bracket's participant IDs (not player IDs)
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $bracket = $bracketsTable->get($match->tournament_bracket_id, contain: ['Participant1', 'Participant2']);

        // Find the participant entities for winner and loser
        $winnerParticipantId = null;
        $loserParticipantId = null;

        if ($bracket->participant1 && $bracket->participant1->user_id == $match->winner_id) {
            $winnerParticipantId = $bracket->participant1->id;
            $loserParticipantId = $bracket->participant2->id;
        } elseif ($bracket->participant2 && $bracket->participant2->user_id == $match->winner_id) {
            $winnerParticipantId = $bracket->participant2->id;
            $loserParticipantId = $bracket->participant1->id;
        }

        if (! $winnerParticipantId || ! $loserParticipantId) {
            throw new \RuntimeException('Could not determine participant IDs');
        }

        // Trigger bracket advancement
        $bracketService->advanceWinner($match->tournament_bracket_id, $winnerParticipantId);
        $bracketService->advanceLoser($match->tournament_bracket_id, $loserParticipantId);

        return $match;
    }
}
