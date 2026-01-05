<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;
use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

class ThrowService
{
    use LocatorAwareTrait;

    public function correctThrow(
        int $throwId,
        string $targetZone,
        bool $isClutchAttempt,
        object $user,
    ): object {
        $throwsTable = $this->fetchTable('Throws');
        $throw = $throwsTable->get(
            $throwId,
            contain: ['Rounds.Matches'],
        );

        $round = $throw->round;
        $match = $round->match;

        // Only allow corrections on incomplete rounds
        if ($round->is_complete) {
            throw new ForbiddenException('Cannot correct throws in completed rounds. Admin access required.');
        }

        // Only allow corrections on in-progress matches
        if ($match->status !== 'in_progress') {
            throw new BadRequestException('Cannot correct throws in matches that are not in progress');
        }

        // Store original values
        $throw->original_target_zone = $throw->target_zone;
        $throw->original_points = $throw->points;

        // Update throw
        $throw->target_zone = $targetZone;
        $throw->is_clutch_attempt = $isClutchAttempt;

        // Recalculate points
        $leaguesTable = $this->fetchTable('Leagues');
        $league = $leaguesTable->get($match->league_id, contain: ['Rulesets']);
        $throw->points = $this->calculatePoints(
            $throw->target_zone,
            $throw->is_clutch_attempt,
            $league->ruleset,
        );

        $throw->is_corrected = true;
        $throw->corrected_at = new DateTime();

        if (! $throwsTable->save($throw)) {
            throw new \RuntimeException('Failed to correct throw');
        }

        // Update round scores
        $this->updateRoundScores($round->id);

        // Increment round version
        $this->incrementRoundVersion($round->id, 'throw_corrected', $user);

        return $throw;
    }

    public function adminCorrectThrow(int $throwId, string $targetZone, bool $isClutchAttempt, object $user): object
    {
        $throwsTable = $this->fetchTable('Throws');
        $throw = $throwsTable->get(
            $throwId,
            contain: ['Rounds.Matches.Leagues.Rulesets'],
        );

        // Store original values if not already corrected
        if (! $throw->is_corrected) {
            $throw->original_target_zone = $throw->target_zone;
            $throw->original_points = $throw->points;
        }

        // Update throw
        $throw->target_zone = $targetZone;
        $throw->is_clutch_attempt = $isClutchAttempt;

        // Recalculate points
        $ruleset = $throw->round->match->league->ruleset;
        $throw->points = $this->calculatePoints(
            $throw->target_zone,
            $throw->is_clutch_attempt,
            $ruleset,
        );

        $throw->is_corrected = true;
        $throw->corrected_by = $user->id;
        $throw->corrected_at = new DateTime();

        if (! $throwsTable->save($throw)) {
            throw new \RuntimeException('Failed to correct throw');
        }

        // Update round scores
        $this->updateRoundScores($throw->round_id);

        // Recalculate round winner
        $this->recalculateRoundWinner($throw->round_id);

        // Recalculate match winner if round was complete
        if ($throw->round->is_complete) {
            $this->recalculateMatchWinner($throw->round->match_id);
        }

        // Increment round version
        $this->incrementRoundVersion($throw->round_id, 'admin_correction', $user);

        return $throw;
    }

    public function deleteThrow(int $throwId, object $user): bool
    {
        $throwsTable = $this->fetchTable('Throws');
        $throw = $throwsTable->get(
            $throwId,
            contain: ['Rounds'],
        );

        $round = $throw->round;

        // Only allow deletion on incomplete rounds
        if ($round->is_complete) {
            throw new ForbiddenException('Cannot delete throws from completed rounds');
        }

        if (! $throwsTable->delete($throw)) {
            throw new \RuntimeException('Failed to delete throw');
        }

        // Update round scores
        $this->updateRoundScores($round->id);

        // Increment round version
        $this->incrementRoundVersion($round->id, 'throw_deleted', $user);

        return true;
    }

    protected function calculatePoints(string $targetZone, bool $isClutch, $ruleset): int
    {
        if ($isClutch) {
            return match ($targetZone) {
                'clutch_outer' => $ruleset->clutch_outer_points,
                'clutch_inner' => $ruleset->clutch_inner_points,
                default => 0,
            };
        }

        return match ($targetZone) {
            'bullseye' => $ruleset->bullseye_points,
            'middle' => $ruleset->middle_ring_points,
            'outer' => $ruleset->outer_ring_points,
            'black_red_line' => $ruleset->allows_line_scoring ? $ruleset->black_red_line_points : 0,
            'red_blue_line' => $ruleset->allows_line_scoring ? $ruleset->red_blue_line_points : 0,
            default => 0,
        };
    }

    protected function updateRoundScores(int $roundId): void
    {
        $roundsTable = $this->fetchTable('Rounds');
        $throwsTable = $this->fetchTable('Throws');

        $round = $roundsTable->get($roundId, contain: ['Matches']);
        $match = $round->match;

        // Calculate scores for both players
        $player1Result = $throwsTable->find()
            ->where([
                'round_id' => $roundId,
                'player_id' => $match->player1_id,
            ])
            ->select(['total' => $throwsTable->find()->func()->sum('points')])
            ->first();
        $player1Score = $player1Result ? ($player1Result->total ?? 0) : 0;

        $player2Result = $throwsTable->find()
            ->where([
                'round_id' => $roundId,
                'player_id' => $match->player2_id,
            ])
            ->select(['total' => $throwsTable->find()->func()->sum('points')])
            ->first();
        $player2Score = $player2Result ? ($player2Result->total ?? 0) : 0;

        $round->player1_score = $player1Score ?? 0;
        $round->player2_score = $player2Score ?? 0;

        $roundsTable->save($round);
    }

    protected function recalculateRoundWinner(int $roundId): void
    {
        $roundsTable = $this->fetchTable('Rounds');
        $round = $roundsTable->get($roundId, contain: ['Matches']);
        $match = $round->match;

        if ($round->player1_score > $round->player2_score) {
            $round->winner_id = $match->player1_id;
        } elseif ($round->player2_score > $round->player1_score) {
            $round->winner_id = $match->player2_id;
        } else {
            $round->winner_id = null; // Tie
        }

        $roundsTable->save($round);
    }

    protected function recalculateMatchWinner(int $matchId): void
    {
        $matchesTable = $this->fetchTable('Matches');
        $roundsTable = $this->fetchTable('Rounds');

        $match = $matchesTable->get($matchId);

        // Get all completed rounds (excluding tiebreaks)
        $rounds = $roundsTable->find()
            ->where([
                'match_id' => $matchId,
                'is_tiebreak' => false,
                'is_complete' => true,
            ])
            ->toArray();

        // Count wins for each player
        $player1Wins = 0;
        $player2Wins = 0;

        foreach ($rounds as $round) {
            if ($round->winner_id === $match->player1_id) {
                $player1Wins++;
            } elseif ($round->winner_id === $match->player2_id) {
                $player2Wins++;
            }
        }

        $match->player1_rounds_won = $player1Wins;
        $match->player2_rounds_won = $player2Wins;

        // Check for match winner (best of 3)
        if ($player1Wins >= 2) {
            $match->winner_id = $match->player1_id;
            $match->status = 'completed';
        } elseif ($player2Wins >= 2) {
            $match->winner_id = $match->player2_id;
            $match->status = 'completed';
        }

        $matchesTable->save($match);
    }

    protected function incrementRoundVersion(int $roundId, string $changeType, object $user): void
    {
        $roundVersionsTable = $this->fetchTable('RoundVersions');
        $roundsTable = $this->fetchTable('Rounds');

        $round = $roundsTable->get($roundId);

        // Increment version
        $round->current_version++;
        $roundsTable->save($round);

        // Create version record
        $version = $roundVersionsTable->newEntity([
            'round_id' => $roundId,
            'version' => $round->current_version,
            'updated_by' => $user->id,
            'change_type' => $changeType,
        ]);

        $roundVersionsTable->save($version);
    }
}
