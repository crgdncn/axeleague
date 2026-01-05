<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Exception\ValidationException;
use App\Service\Entity\LeagueService;
use App\Validator\Request\CreateLeagueRequest;
use App\Validator\Request\GetLeaguesRequest;
use App\Validator\Request\UpdateArenasRequest;
use App\Validator\Request\UpdateLeagueRequest;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use RuntimeException;

class LeaguesController extends ApiController
{
    public function index(
        LeagueService $leagueService,
        GetLeaguesRequest $validator,
    ): Response {
        try {
            $validated = $validator->validate($this->request->getQueryParams());

            // Status is already a LeagueStatus enum or null from validator
            $query = $leagueService->getFilteredQuery(
                $validated['status'],
            );

            $paginated = $this->paginate($query);

            return $this->paginatedResponse($paginated, 'leagues');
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

    public function view($id, LeagueService $leagueService): Response
    {
        $league = $leagueService->getLeague(
            (int) $id,
            ['Rulesets', 'Weeks', 'Registrations.Users', 'Arenas'],
        );

        return $this->jsonResponse(['league' => $league]);
    }

    public function add(
        LeagueService $leagueService,
        CreateLeagueRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            $league = $leagueService->createLeague(
                name: $validated['name'],
                rulesetId: $validated['ruleset_id'],
                dayOfWeek: $validated['day_of_week'],
                time: $validated['time'],
                startDate: $validated['start_date'],
                endDate: $validated['end_date'],
                duration: $validated['duration'],
                isMarathon: $validated['is_marathon'],
                cost: $validated['cost'],
                minPlayers: $validated['min_players'],
                maxPlayers: $validated['max_players'],
            );

            return $this->jsonResponse(['league' => $league], 201);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function edit(
        int|string $id,
        LeagueService $leagueService,
        UpdateLeagueRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            // Get existing league for defaults
            try {
                $existingLeague = $leagueService->getLeague((int) $id);
            } catch (\Exception $e) {
                return $this->errorResponse('League not found', 404);
            }

            $league = $leagueService->updateLeague(
                id: (int) $id,
                name: $validated['name'] ?? $existingLeague->name,
                rulesetId: $validated['ruleset_id'] ?? $existingLeague->ruleset_id,
                dayOfWeek: $validated['day_of_week'] ?? $existingLeague->day_of_week,
                time: $validated['time'] ?? $existingLeague->time->format('H:i:s'),
                startDate: $validated['start_date'] ?? $existingLeague->start_date,
                endDate: $validated['end_date'] ?? $existingLeague->end_date,
                duration: $validated['duration'] ?? $existingLeague->duration,
                isMarathon: $validated['is_marathon'] ?? $existingLeague->is_marathon,
                cost: $validated['cost'] ?? $existingLeague->cost,
                minPlayers: $validated['min_players'] ?? $existingLeague->min_players ?? 12,
                maxPlayers: $validated['max_players'] ?? $existingLeague->max_players ?? 28,
            );

            // Reload the league with associations to populate virtual fields like enrolled_players
            $league = $leagueService->getLeague(
                $league->id,
                ['Rulesets', 'Registrations', 'Arenas'],
            );

            return $this->jsonResponse(['league' => $league]);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function delete(
        int|string $id,
        LeagueService $leagueService,
    ): Response {
        $this->requireAdmin();

        try {
            $leagueService->deleteLeague((int) $id);

            return $this->jsonResponse(['success' => true]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function updateArenas(
        int|string $id,
        LeagueService $leagueService,
        UpdateArenasRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            $league = $leagueService->updateLeagueArenas((int) $id, $validated['arena_ids']);

            return $this->jsonResponse(['league' => $league]);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (RuntimeException $e) {
            // Handle arena conflicts (409) or other errors (400)
            $statusCode = str_contains($e->getMessage(), 'Arena conflict') ? 409 : 400;

            return $this->errorResponse($e->getMessage(), $statusCode);
        }
    }

    public function generateSchedule(
        int|string $id,
        LeagueService $leagueService,
    ): Response {
        $this->requireAdmin();

        try {
            $league = $leagueService->generateSchedule((int) $id);

            return $this->jsonResponse(['success' => true, 'league' => $league]);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function myLeagues(LeagueService $leagueService): Response
    {
        $user = $this->getCurrentUser();

        $leagues = $leagueService->getMyLeagues($user->id);

        return $this->jsonResponse(['leagues' => $leagues]);
    }
}
