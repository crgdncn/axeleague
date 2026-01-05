<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Exception\ValidationException;
use App\Service\Entity\TournamentService;
use App\Validator\Request\CreateTournamentRequest;
use Cake\Http\Response;

class TournamentsController extends ApiController
{
    /**
     * Create a tournament for a league
     *
     * POST /api/leagues/{leagueId}/tournaments
     *
     * @param int $leagueId League ID
     * @param TournamentService $tournamentService Injected tournament service
     * @param CreateTournamentRequest $validator Request validator
     * @return Response JSON response
     */
    public function create(
        $leagueId,
        TournamentService $tournamentService,
        CreateTournamentRequest $validator,
    ): Response {
        $this->requireLeagueRunner();

        try {
            $validated = $validator->validate($this->request->getData());

            $tournament = $tournamentService->createTournament(
                leagueId: (int) $leagueId,
                maxParticipants: $validated['max_participants'],
            );

            return $this->jsonResponse([
                'tournament' => $tournament,
            ], 201);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * View tournament details
     *
     * GET /api/tournaments/{id}
     *
     * @param int $id Tournament ID
     * @return Response JSON response
     */
    public function view($id): Response
    {
        try {
            $tournamentsTable = $this->fetchTable('Tournaments');
            $tournament = $tournamentsTable->get($id, [
                'contain' => [
                    'Leagues',
                    'TournamentParticipants.Users',
                    'TournamentBrackets.Match',
                    'TournamentBrackets.Participant1.User',
                    'TournamentBrackets.Participant2.User',
                    'TournamentBrackets.Winner.User',
                ],
            ]);

            return $this->jsonResponse([
                'tournament' => $tournament,
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 404);
        }
    }

    /**
     * Generate bracket for tournament
     *
     * POST /api/tournaments/{id}/generate-bracket
     *
     * @param int $id Tournament ID
     * @param TournamentService $tournamentService Injected tournament service
     * @return Response JSON response
     */
    public function generateBracket($id, TournamentService $tournamentService): Response
    {
        $this->requireLeagueRunner();

        try {
            $bracket = $tournamentService->generateBracket((int) $id);

            return $this->jsonResponse([
                'bracket' => $bracket,
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Start tournament
     *
     * PUT /api/tournaments/{id}/start
     *
     * @param int $id Tournament ID
     * @param TournamentService $tournamentService Injected tournament service
     * @return Response JSON response
     */
    public function start($id, TournamentService $tournamentService): Response
    {
        $this->requireLeagueRunner();

        try {
            $tournament = $tournamentService->startTournament((int) $id);

            return $this->jsonResponse([
                'tournament' => $tournament,
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Complete tournament
     *
     * PUT /api/tournaments/{id}/complete
     *
     * @param int $id Tournament ID
     * @param TournamentService $tournamentService Injected tournament service
     * @return Response JSON response
     */
    public function complete($id, TournamentService $tournamentService): Response
    {
        $this->requireLeagueRunner();

        try {
            $tournament = $tournamentService->completeTournament((int) $id);

            return $this->jsonResponse([
                'tournament' => $tournament,
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Mark participant as absent
     *
     * PUT /api/tournaments/{tournamentId}/participants/{userId}/mark-absent
     *
     * @param int $tournamentId Tournament ID
     * @param int $userId User ID
     * @param TournamentService $tournamentService Injected tournament service
     * @return Response JSON response
     */
    public function markAbsent($tournamentId, $userId, TournamentService $tournamentService): Response
    {
        $this->requireLeagueRunner();

        try {
            $currentUser = $this->getCurrentUser();
            $participant = $tournamentService->markParticipantAbsent(
                (int) $tournamentId,
                (int) $userId,
                (int) $currentUser->id,
            );

            return $this->jsonResponse([
                'participant' => $participant,
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Unmark participant as absent
     *
     * DELETE /api/tournaments/{tournamentId}/participants/{userId}/mark-absent
     *
     * @param int $tournamentId Tournament ID
     * @param int $userId User ID
     * @param TournamentService $tournamentService Injected tournament service
     * @return Response JSON response
     */
    public function unmarkAbsent($tournamentId, $userId, TournamentService $tournamentService): Response
    {
        $this->requireLeagueRunner();

        try {
            $participant = $tournamentService->unmarkParticipantAbsent(
                (int) $tournamentId,
                (int) $userId,
            );

            return $this->jsonResponse([
                'participant' => $participant,
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }
}
