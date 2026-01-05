<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Locator\LocatorAwareTrait;

class TournamentService
{
    use LocatorAwareTrait;

    public function __construct(
        private StandingsService $standingsService,
        private BracketService $bracketService,
        private PlayerAxeNameService $playerAxeNameService,
    ) {}

    /**
     * Create a tournament for a league
     *
     * @param int $leagueId League ID
     * @param int $maxParticipants Maximum number of participants (default: 16)
     * @return object Tournament entity
     */
    public function createTournament(int $leagueId, int $maxParticipants = 16): object
    {
        $tournamentsTable = $this->fetchTable('Tournaments');
        $participantsTable = $this->fetchTable('TournamentParticipants');
        $leaguesTable = $this->fetchTable('Leagues');

        // Validate league exists
        if (! $leaguesTable->exists(['id' => $leagueId])) {
            throw new \RuntimeException('League not found');
        }

        // Check if tournament already exists for this league
        if ($tournamentsTable->exists(['league_id' => $leagueId])) {
            throw new \RuntimeException('Tournament already exists for this league');
        }

        // Validate minimum participants
        if ($maxParticipants < 2) {
            throw new \RuntimeException('Tournament requires at least 2 participants');
        }

        // Check if league has enough participants
        if (! $this->standingsService->hasMinimumParticipants($leagueId, 2)) {
            throw new \RuntimeException('League does not have enough participants for a tournament');
        }

        // Get top N participants from standings
        $topPlayers = $this->standingsService->getTopParticipants($leagueId, $maxParticipants);

        $actualParticipants = count($topPlayers);

        if ($actualParticipants < 2) {
            throw new \RuntimeException('Not enough participants qualified for tournament');
        }

        // Create tournament
        $tournament = $tournamentsTable->newEntity([
            'league_id' => $leagueId,
            'max_participants' => $maxParticipants,
            'actual_participants' => $actualParticipants,
            'status' => 'pending',
        ]);

        if (! $tournamentsTable->save($tournament)) {
            throw new \RuntimeException('Failed to create tournament');
        }

        // Create participant records
        foreach ($topPlayers as $player) {
            $participant = $participantsTable->newEntity([
                'tournament_id' => $tournament->id,
                'user_id' => $player->user_id,
                'seed_position' => $player->seed_position,
                'is_absent' => false,
            ]);

            if (! $participantsTable->save($participant)) {
                throw new \RuntimeException('Failed to create tournament participant');
            }
        }

        return $tournamentsTable->get($tournament->id, contain: ['Leagues', 'TournamentParticipants.Users']);
    }

    /**
     * Generate bracket for tournament
     *
     * @param int $tournamentId Tournament ID
     * @return array Bracket structure
     */
    public function generateBracket(int $tournamentId): array
    {
        $tournamentsTable = $this->fetchTable('Tournaments');
        $participantsTable = $this->fetchTable('TournamentParticipants');

        $tournament = $tournamentsTable->get($tournamentId);

        if ($tournament->status !== 'pending') {
            throw new \RuntimeException('Bracket can only be generated for pending tournaments');
        }

        // Get non-absent participants
        $participants = $participantsTable->find()
            ->where([
                'tournament_id' => $tournamentId,
                'is_absent' => false,
            ])
            ->orderBy(['seed_position' => 'ASC'])
            ->toArray();

        if (count($participants) < 2) {
            throw new \RuntimeException('Not enough participants to generate bracket');
        }

        // Generate bracket structure
        $bracket = $this->bracketService->generateDoubleEliminationBracket($participants, $tournamentId);

        // Lock participant axe names (cannot be changed once bracket is generated)
        $this->playerAxeNameService->lockTournamentNames($tournamentId);

        // Update tournament status
        $tournament->status = 'in_progress';
        $tournament->starts_at = new DateTime();
        $tournamentsTable->save($tournament);

        return $bracket;
    }

    /**
     * Mark a participant as absent
     *
     * @param int $tournamentId Tournament ID
     * @param int $userId User ID
     * @param int $markedBy User ID of person marking absent
     * @return object Tournament participant entity
     */
    public function markParticipantAbsent(int $tournamentId, int $userId, int $markedBy): object
    {
        $tournamentsTable = $this->fetchTable('Tournaments');
        $participantsTable = $this->fetchTable('TournamentParticipants');

        $tournament = $tournamentsTable->get($tournamentId);

        if ($tournament->status !== 'pending') {
            throw new \RuntimeException('Participants can only be marked absent before bracket generation');
        }

        $participant = $participantsTable->find()
            ->where([
                'tournament_id' => $tournamentId,
                'user_id' => $userId,
            ])
            ->first();

        if (! $participant) {
            throw new \RuntimeException('Participant not found');
        }

        $participant->is_absent = true;
        $participant->marked_absent_by = $markedBy;
        $participant->marked_absent_at = new DateTime();

        if (! $participantsTable->save($participant)) {
            throw new \RuntimeException('Failed to mark participant as absent');
        }

        return $participant;
    }

    /**
     * Unmark a participant as absent
     *
     * @param int $tournamentId Tournament ID
     * @param int $userId User ID
     * @return object Tournament participant entity
     */
    public function unmarkParticipantAbsent(int $tournamentId, int $userId): object
    {
        $tournamentsTable = $this->fetchTable('Tournaments');
        $participantsTable = $this->fetchTable('TournamentParticipants');

        $tournament = $tournamentsTable->get($tournamentId);

        if ($tournament->status !== 'pending') {
            throw new \RuntimeException('Participants can only be unmarked absent before bracket generation');
        }

        $participant = $participantsTable->find()
            ->where([
                'tournament_id' => $tournamentId,
                'user_id' => $userId,
            ])
            ->first();

        if (! $participant) {
            throw new \RuntimeException('Participant not found');
        }

        $participant->is_absent = false;
        $participant->marked_absent_by = null;
        $participant->marked_absent_at = null;

        if (! $participantsTable->save($participant)) {
            throw new \RuntimeException('Failed to unmark participant as absent');
        }

        return $participant;
    }

    /**
     * Start tournament
     *
     * @param int $tournamentId Tournament ID
     * @return object Tournament entity
     */
    public function startTournament(int $tournamentId): object
    {
        $tournamentsTable = $this->fetchTable('Tournaments');

        $tournament = $tournamentsTable->get($tournamentId);

        if ($tournament->status !== 'pending') {
            throw new \RuntimeException('Only pending tournaments can be started');
        }

        $tournament->status = 'in_progress';
        $tournament->starts_at = new DateTime();

        if (! $tournamentsTable->save($tournament)) {
            throw new \RuntimeException('Failed to start tournament');
        }

        return $tournament;
    }

    /**
     * Complete tournament
     *
     * @param int $tournamentId Tournament ID
     * @return object Tournament entity
     */
    public function completeTournament(int $tournamentId): object
    {
        $tournamentsTable = $this->fetchTable('Tournaments');

        $tournament = $tournamentsTable->get($tournamentId);

        if ($tournament->status !== 'in_progress') {
            throw new \RuntimeException('Only in-progress tournaments can be completed');
        }

        $tournament->status = 'completed';
        $tournament->completed_at = new DateTime();

        if (! $tournamentsTable->save($tournament)) {
            throw new \RuntimeException('Failed to complete tournament');
        }

        return $tournament;
    }
}
