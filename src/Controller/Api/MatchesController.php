<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Exception\ValidationException;
use App\Service\Entity\MatchService;
use App\Service\Entity\PlayerAxeNameService;
use App\Service\Entity\ScoringService;
use App\Validator\Request\ForfeitMatchRequest;
use App\Validator\Request\GetMatchesRequest;
use App\Validator\Request\LockMatchRequest;
use App\Validator\Request\MoveMatchRequest;
use App\Validator\Request\RecordThrowRequest;
use App\Validator\Request\ResetMatchRequest;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;

class MatchesController extends ApiController
{
    public function index(
        PlayerAxeNameService $axeNameService,
        GetMatchesRequest $validator,
    ): Response {
        try {
            // Validate query parameters
            $validated = $validator->validate($this->request->getQueryParams());

            $query = $this->Matches->find()
                ->contain(['Player1', 'Player2', 'Lanes', 'Leagues', 'Weeks'])
                ->orderBy(['Matches.id' => 'DESC']);

            if ($validated['league_id'] !== null) {
                $query->where(['Matches.league_id' => $validated['league_id']]);
            }

            if ($validated['week_id'] !== null) {
                $query->where(['Matches.week_id' => $validated['week_id']]);
            }

            $paginated = $this->paginate($query);

            // Enrich each match with display names
            foreach ($paginated as $match) {
                if ($match->player1) {
                    $match->player1->display_name = $axeNameService->getDisplayName(
                        $match->player1->id,
                        $match->league_id,
                    );
                }

                if ($match->player2) {
                    $match->player2->display_name = $axeNameService->getDisplayName(
                        $match->player2->id,
                        $match->league_id,
                    );
                }
            }

            return $this->paginatedResponse($paginated, 'matches');
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (NotFoundException $e) {
            return $this->errorResponse('Invalid page requested', 404);
        }
    }

    public function view($id, PlayerAxeNameService $axeNameService): Response
    {
        $match = $this->Matches->get(
            $id,
            contain: [
                'Player1',
                'Player2',
                'Lanes',
                'Leagues.Rulesets',
                'Leagues.Arenas.Lanes',
                'Weeks',
                'Rounds.Throws',
            ],
        );

        // Enrich with display names
        if ($match->player1) {
            $match->player1->display_name = $axeNameService->getDisplayName(
                $match->player1->id,
                $match->league_id,
            );
        }

        if ($match->player2) {
            $match->player2->display_name = $axeNameService->getDisplayName(
                $match->player2->id,
                $match->league_id,
            );
        }

        return $this->jsonResponse(['match' => $match]);
    }

    public function move(
        MatchService $matchService,
        MoveMatchRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            $match = $matchService->moveMatch(
                $validated['match_id'],
                $validated['week_id'],
            );

            return $this->jsonResponse(['match' => $match]);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function forfeit(
        $id,
        MatchService $matchService,
        ForfeitMatchRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            $match = $matchService->forfeitMatch(
                (int) $id,
                $validated['forfeit_player_id'],
            );

            return $this->jsonResponse(['match' => $match]);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function recordThrow(
        $id,
        ScoringService $scoringService,
        RecordThrowRequest $validator,
    ): Response {
        $this->requireLeagueRunner();

        try {
            $validated = $validator->validate($this->request->getData());

            $throw = $scoringService->recordThrow(
                (int) $id,
                $validated['player_id'],
                $validated['target_zone'],
                $validated['is_clutch_attempt'],
                $validated['round_number'],
            );

            return $this->jsonResponse(['throw' => $throw], 201);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function lock(
        $id,
        MatchService $matchService,
        LockMatchRequest $validator,
    ): Response {
        $this->requireLeagueRunner();

        try {
            $validated = $validator->validate($this->request->getData());

            $matchService->lockMatch(
                (int) $id,
                $validated['lane_id'],
            );

            // Reload match with all associations to include the newly created first round
            $match = $this->Matches->get(
                $id,
                contain: [
                    'Player1',
                    'Player2',
                    'Lanes',
                    'Leagues.Rulesets',
                    'Weeks',
                    'Rounds.Throws',
                ],
            );

            return $this->jsonResponse(['match' => $match]);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function unlock($id, MatchService $matchService): Response
    {
        $this->requireLeagueRunner();

        try {
            $match = $matchService->unlockMatch((int) $id);

            return $this->jsonResponse(['match' => $match]);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function reset(
        $id,
        MatchService $matchService,
        ResetMatchRequest $validator,
    ): Response {
        $this->requireLeagueRunner();

        try {
            $validated = $validator->validate($this->request->getData());

            $match = $matchService->resetMatch((int) $id, $validated['clear_rounds']);

            return $this->jsonResponse([
                'match' => $match,
                'message' => 'Match has been reset to scheduled status',
            ]);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function completeRound($id, ScoringService $scoringService): Response
    {
        $this->requireLeagueRunner();

        try {
            $match = $scoringService->completeCurrentRound((int) $id);

            return $this->jsonResponse(['match' => $match]);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }
}
