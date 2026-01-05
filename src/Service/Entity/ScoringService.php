<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\ORM\Locator\LocatorAwareTrait;

class ScoringService
{
    use LocatorAwareTrait;

    public function recordThrow(
        int $matchId,
        int $playerId,
        string $targetZone,
        bool $isClutchAttempt,
        int $roundNumber,
    ): object {
        $matchesTable = $this->fetchTable('Matches');
        $roundsTable = $this->fetchTable('Rounds');
        $throwsTable = $this->fetchTable('Throws');

        $match = $matchesTable->get($matchId, contain: ['Leagues.Rulesets']);

        // Get or create round
        $round = $roundsTable->find()
            ->where([
                'match_id' => $match->id,
                'round_number' => $roundNumber,
            ])
            ->first();

        if (! $round) {
            $round = $roundsTable->newEntity([
                'match_id' => $match->id,
                'round_number' => $roundNumber,
            ]);
            $roundsTable->save($round);
        }

        // Calculate points
        $ruleset = $match->league->ruleset;
        $points = $this->calculatePoints($targetZone, $isClutchAttempt, $ruleset);

        // Get next throw number
        $throwCount = $throwsTable->find()
            ->where([
                'round_id' => $round->id,
                'player_id' => $playerId,
            ])
            ->count();

        $throw = $throwsTable->newEntity([
            'round_id' => $round->id,
            'player_id' => $playerId,
            'throw_number' => $throwCount + 1,
            'target_zone' => $targetZone,
            'is_clutch_attempt' => $isClutchAttempt,
            'points' => $points,
        ]);

        if (! $throwsTable->save($throw)) {
            throw new \RuntimeException('Failed to record throw');
        }

        // Update round scores
        $this->updateRoundScores($round->id);

        // Note: Round completion is now manual via completeCurrentRound()
        // to allow scorers time to review and correct mistakes

        return $throw;
    }

    /**
     * Manually complete the current round and advance to next round if needed
     */
    public function completeCurrentRound(int $matchId): object
    {
        $matchesTable = $this->fetchTable('Matches');
        $roundsTable = $this->fetchTable('Rounds');
        $throwsTable = $this->fetchTable('Throws');

        $match = $matchesTable->get($matchId);

        // Find the current incomplete round
        $round = $roundsTable->find()
            ->where([
                'match_id' => $matchId,
                'is_complete' => false,
            ])
            ->orderBy(['round_number' => 'ASC'])
            ->first();

        if (!$round) {
            throw new \RuntimeException('No incomplete round found for this match');
        }

        // Verify both players have thrown 5 times
        $player1Throws = $throwsTable->find()
            ->where(['round_id' => $round->id, 'player_id' => $match->player1_id])
            ->count();

        $player2Throws = $throwsTable->find()
            ->where(['round_id' => $round->id, 'player_id' => $match->player2_id])
            ->count();

        if ($player1Throws < 5 || $player2Throws < 5) {
            throw new \RuntimeException(
                "Cannot complete round: Player 1 has {$player1Throws}/5 throws, Player 2 has {$player2Throws}/5 throws",
            );
        }

        // Complete the round
        $this->completeRound($round->id);

        // Return the updated match with all associations
        return $matchesTable->get($matchId, contain: [
            'Player1',
            'Player2',
            'Lanes',
            'Leagues.Rulesets',
            'Weeks',
            'Rounds.Throws',
        ]);
    }

    protected function calculatePoints(
        string $targetZone,
        bool $isClutch,
        object $ruleset,
    ): int {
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

        $player1Score = $throwsTable->find()
            ->where([
                'round_id' => $roundId,
                'player_id' => $match->player1_id,
            ])
            ->select(['total' => $throwsTable->find()->func()->sum('points')])
            ->first();
        $player1Score = $player1Score ? ($player1Score->total ?? 0) : 0;

        $player2Score = $throwsTable->find()
            ->where([
                'round_id' => $roundId,
                'player_id' => $match->player2_id,
            ])
            ->select(['total' => $throwsTable->find()->func()->sum('points')])
            ->first();
        $player2Score = $player2Score ? ($player2Score->total ?? 0) : 0;

        $round->player1_score = $player1Score;
        $round->player2_score = $player2Score;

        $roundsTable->save($round);
    }

    protected function completeRound(int $roundId): void
    {
        $roundsTable = $this->fetchTable('Rounds');
        $matchesTable = $this->fetchTable('Matches');

        $round = $roundsTable->get(
            $roundId,
            contain: ['Matches'],
        );
        $match = $round->match;

        // Determine winner
        $round->winner_id = match (true) {
            $round->player1_score > $round->player2_score => $match->player1_id,
            $round->player2_score > $round->player1_score => $match->player2_id,
            default => null,
        };

        // For tournament matches, rounds cannot end in a tie
        if ($match->is_tournament_match && $round->winner_id === null) {
            throw new \RuntimeException(
                'Tournament rounds cannot tie. A tiebreak round must be played.',
            );
        }

        $round->is_complete = true;
        $roundsTable->save($round);

        // Update match rounds won
        $rounds = $roundsTable->find()
            ->where(['match_id' => $match->id, 'is_complete' => true])
            ->toArray();

        $player1Wins = 0;
        $player2Wins = 0;

        foreach ($rounds as $r) {
            if ($r->winner_id == $match->player1_id) {
                $player1Wins++;
            } elseif ($r->winner_id == $match->player2_id) {
                $player2Wins++;
            }
        }

        $match->player1_rounds_won = $player1Wins;
        $match->player2_rounds_won = $player2Wins;

        // Check if match is complete (best of 3)
        if ($player1Wins >= 2) {
            $match->winner_id = $match->player1_id;
            $match->status = 'completed';
        } elseif ($player2Wins >= 2) {
            $match->winner_id = $match->player2_id;
            $match->status = 'completed';
        } else {
            // Match is not complete - create next round if needed (max 3 rounds for regular matches)
            if ($round->round_number < 3) {
                $nextRoundNumber = $round->round_number + 1;
                $existingNextRound = $roundsTable->find()
                    ->where([
                        'match_id' => $match->id,
                        'round_number' => $nextRoundNumber,
                    ])
                    ->first();

                if (! $existingNextRound) {
                    $nextRound = $roundsTable->newEntity([
                        'match_id' => $match->id,
                        'round_number' => $nextRoundNumber,
                        'player1_score' => 0,
                        'player2_score' => 0,
                        'is_complete' => false,
                        'is_tiebreak' => false,
                    ]);
                    $roundsTable->save($nextRound);
                }
            }
        }

        $matchesTable->save($match);
    }
}
