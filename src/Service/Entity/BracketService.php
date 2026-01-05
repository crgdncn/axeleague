<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\ORM\Locator\LocatorAwareTrait;

class BracketService
{
    use LocatorAwareTrait;

    /**
     * Generate a complete double elimination bracket
     *
     * @param array $participants Array of tournament participants with seed_position
     * @param int $tournamentId The tournament ID
     * @return array Array with 'winners' and 'losers' bracket structures
     */
    public function generateDoubleEliminationBracket(array $participants, int $tournamentId): array
    {
        $bracketsTable = $this->fetchTable('TournamentBrackets');

        // Calculate bracket structure
        $structure = $this->calculateBracketStructure(count($participants));

        // Seed participants
        $seededPairs = $this->seedParticipants($participants, $structure['bracket_size']);

        // Generate winners bracket
        $winnersBrackets = $this->generateWinnersBracket($tournamentId, $seededPairs, $structure);

        // Generate losers bracket
        $losersBrackets = $this->generateLosersBracket($tournamentId, $structure);

        // Save all brackets first to get IDs
        foreach (collection($winnersBrackets)->merge($losersBrackets) as $bracket) {
            $bracketsTable->save($bracket);
        }

        // Link brackets together (now they have IDs)
        $this->linkBrackets($winnersBrackets, $losersBrackets);

        // Save again to persist the links
        foreach (collection($winnersBrackets)->merge($losersBrackets) as $bracket) {
            $bracketsTable->save($bracket);
        }

        return [
            'winners' => $winnersBrackets,
            'losers' => $losersBrackets,
            'structure' => $structure,
        ];
    }

    /**
     * Calculate bracket structure based on participant count
     *
     * @param int $participantCount Number of participants
     * @return array Structure information
     */
    protected function calculateBracketStructure(int $participantCount): array
    {
        // Find next power of 2
        $bracketSize = (int) pow(2, ceil(log($participantCount, 2)));
        $byeCount = $bracketSize - $participantCount;

        // Winners bracket rounds (e.g., 16 participants = 4 rounds)
        $winnersRounds = (int) log($bracketSize, 2);

        // Losers bracket has 2N-2 rounds for N rounds in winners
        $losersRounds = ($winnersRounds * 2) - 1;

        return [
            'participant_count' => $participantCount,
            'bracket_size' => $bracketSize,
            'bye_count' => $byeCount,
            'winners_rounds' => $winnersRounds,
            'losers_rounds' => $losersRounds,
        ];
    }

    /**
     * Seed participants using standard tournament seeding (1v16, 2v15, etc.)
     *
     * @param array $participants Participants with seed_position
     * @param int $bracketSize Size of bracket (power of 2)
     * @return array Array of participant pairs
     */
    protected function seedParticipants(array $participants, int $bracketSize): array
    {
        // Sort by seed position
        usort($participants, fn($a, $b) => $a->seed_position <=> $b->seed_position);

        $pairs = [];
        $halfSize = $bracketSize / 2;

        // Create matchups: 1v16, 2v15, 3v14, etc.
        for ($i = 1; $i <= $halfSize; $i++) {
            $highSeed = $i - 1; // 0-indexed
            $lowSeed = $bracketSize - $i; // 0-indexed

            $participant1 = $participants[$highSeed] ?? null;
            $participant2 = ($lowSeed < count($participants)) ? $participants[$lowSeed] : null;

            // Check if this is a bye (participant2 doesn't exist)
            $isBye = $participant2 === null;

            $pairs[] = [
                'participant1' => $participant1,
                'participant2' => $participant2,
                'is_bye' => $isBye,
            ];
        }

        return $pairs;
    }

    /**
     * Generate winners bracket
     *
     * @param int $tournamentId Tournament ID
     * @param array $seededPairs Seeded participant pairs
     * @param array $structure Bracket structure
     * @return array Array of bracket entities
     */
    protected function generateWinnersBracket(int $tournamentId, array $seededPairs, array $structure): array
    {
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $brackets = [];

        // Round 1: Create brackets for all seeded pairs
        $matchNumber = 1;
        foreach ($seededPairs as $pair) {
            $bracket = $bracketsTable->newEntity([
                'tournament_id' => $tournamentId,
                'bracket_type' => 'winners',
                'round_number' => 1,
                'match_number' => $matchNumber,
                'participant1_id' => $pair['participant1']->id ?? null,
                'participant2_id' => $pair['participant2']->id ?? null,
                'is_bye' => $pair['is_bye'],
            ]);

            // If it's a bye, mark as complete with participant1 as winner
            if ($pair['is_bye']) {
                $bracket->is_complete = true;
                $bracket->winner_id = $pair['participant1']->id;
            }

            $brackets[] = $bracket;
            $matchNumber++;
        }

        // Subsequent rounds: Create empty brackets
        for ($round = 2; $round <= $structure['winners_rounds']; $round++) {
            $matchesInRound = (int) pow(2, $structure['winners_rounds'] - $round);

            for ($match = 1; $match <= $matchesInRound; $match++) {
                $bracket = $bracketsTable->newEntity([
                    'tournament_id' => $tournamentId,
                    'bracket_type' => 'winners',
                    'round_number' => $round,
                    'match_number' => $match,
                ]);

                $brackets[] = $bracket;
            }
        }

        return $brackets;
    }

    /**
     * Generate losers bracket
     *
     * @param int $tournamentId Tournament ID
     * @param array $structure Bracket structure
     * @return array Array of bracket entities
     */
    protected function generateLosersBracket(int $tournamentId, array $structure): array
    {
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $brackets = [];

        for ($round = 1; $round <= $structure['losers_rounds']; $round++) {
            // Losers bracket structure alternates between receiving losers and playing matches
            // Odd rounds: receive losers from winners bracket
            // Even rounds: winners play against each other

            $isOddRound = ($round % 2) === 1;
            $winnersRoundLosing = (int) ceil($round / 2) + 1;

            if ($isOddRound) {
                // Odd round: matches = losers from winners bracket round N
                $matchesInRound = (int) pow(2, $structure['winners_rounds'] - $winnersRoundLosing);
            } else {
                // Even round: winners from previous losers round play each other
                $matchesInRound = (int) pow(2, $structure['winners_rounds'] - $winnersRoundLosing);
            }

            for ($match = 1; $match <= $matchesInRound; $match++) {
                $bracket = $bracketsTable->newEntity([
                    'tournament_id' => $tournamentId,
                    'bracket_type' => 'losers',
                    'round_number' => $round,
                    'match_number' => $match,
                ]);

                $brackets[] = $bracket;
            }
        }

        return $brackets;
    }

    /**
     * Link brackets together with advancement paths
     *
     * @param array $winnersBrackets Winners bracket entities
     * @param array $losersBrackets Losers bracket entities
     * @return void
     */
    protected function linkBrackets(array $winnersBrackets, array $losersBrackets): void
    {
        // Link winners bracket advancement
        foreach ($winnersBrackets as $bracket) {
            // Find next round winners bracket match (all brackets except finals)
            $nextRound = $bracket->round_number + 1;
            $nextMatch = (int) ceil($bracket->match_number / 2);

            $feedsTo = $this->findBracket($winnersBrackets, 'winners', $nextRound, $nextMatch);
            if ($feedsTo) {
                $bracket->feeds_to_bracket_id = $feedsTo->id;
            }

            // Round 1 losers go to losers bracket round 1
            if ($bracket->round_number === 1 && ! $bracket->is_bye) {
                $loserFeedsTo = $this->findBracket($losersBrackets, 'losers', 1, $bracket->match_number);
                if ($loserFeedsTo) {
                    $bracket->loser_feeds_to_bracket_id = $loserFeedsTo->id;
                }
            }
        }
    }

    /**
     * Find a bracket by criteria
     *
     * @param array $brackets Array of bracket entities
     * @param string $type Bracket type
     * @param int $round Round number
     * @param int $match Match number
     * @return object|null Bracket entity or null
     */
    protected function findBracket(array $brackets, string $type, int $round, int $match): ?object
    {
        foreach ($brackets as $bracket) {
            if (
                $bracket->bracket_type === $type
                && $bracket->round_number === $round
                && $bracket->match_number === $match
            ) {
                return $bracket;
            }
        }

        return null;
    }

    /**
     * Advance winner to next bracket
     *
     * @param int $bracketId Bracket ID
     * @param int $winnerId Winner participant ID
     * @return void
     */
    public function advanceWinner(int $bracketId, int $winnerId): void
    {
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $bracket = $bracketsTable->get($bracketId);

        // Mark current bracket complete
        $bracket->winner_id = $winnerId;
        $bracket->is_complete = true;
        $bracketsTable->save($bracket);

        // Advance to next bracket if exists
        if ($bracket->feeds_to_bracket_id) {
            $nextBracket = $bracketsTable->get($bracket->feeds_to_bracket_id);

            // Assign winner to next bracket
            if ($nextBracket->participant1_id === null) {
                $nextBracket->participant1_id = $winnerId;
            } else {
                $nextBracket->participant2_id = $winnerId;
            }

            $bracketsTable->save($nextBracket);
        }
    }

    /**
     * Advance loser to losers bracket
     *
     * @param int $bracketId Bracket ID
     * @param int $loserId Loser participant ID
     * @return void
     */
    public function advanceLoser(int $bracketId, int $loserId): void
    {
        $bracketsTable = $this->fetchTable('TournamentBrackets');
        $bracket = $bracketsTable->get($bracketId);

        // Mark loser on current bracket
        $bracket->loser_id = $loserId;
        $bracketsTable->save($bracket);

        // Advance to losers bracket if exists
        if ($bracket->loser_feeds_to_bracket_id) {
            $loserBracket = $bracketsTable->get($bracket->loser_feeds_to_bracket_id);

            // Assign loser to losers bracket
            if ($loserBracket->participant1_id === null) {
                $loserBracket->participant1_id = $loserId;
            } else {
                $loserBracket->participant2_id = $loserId;
            }

            $bracketsTable->save($loserBracket);
        }
    }
}
