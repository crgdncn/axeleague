<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Exception\ValidationException;
use App\Service\Entity\PlayerAxeNameService;
use App\Validator\Request\UpdateAxeNameRequest;
use Cake\Http\Response;

class PlayerAxeNamesController extends ApiController
{
    /**
     * Get current user's axe name
     *
     * GET /api/player-axe-names/current
     */
    public function current(): Response
    {
        $user = $this->getCurrentUser();

        $axeNamesTable = $this->fetchTable('PlayerAxeNames');

        $record = $axeNamesTable->find()
            ->where([
                'user_id' => $user->id,
                'is_current' => true,
                'league_id IS' => null,
                'tournament_id IS' => null,
            ])
            ->first();

        return $this->jsonResponse([
            'axe_name' => $record?->axe_name,
        ]);
    }

    /**
     * Update current user's axe name
     *
     * PUT /api/player-axe-names/current
     */
    public function updateCurrent(
        PlayerAxeNameService $service,
        UpdateAxeNameRequest $validator,
    ): Response {
        try {
            $validated = $validator->validate($this->request->getData());

            $user = $this->getCurrentUser();

            $record = $service->updateCurrentAxeName($user->id, $validated['axe_name']);

            return $this->jsonResponse([
                'axe_name' => $record,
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
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 500);
        }
    }

    /**
     * Delete current user's axe name
     *
     * DELETE /api/player-axe-names/current
     */
    public function deleteCurrent(): Response
    {
        $user = $this->getCurrentUser();

        $axeNamesTable = $this->fetchTable('PlayerAxeNames');

        $record = $axeNamesTable->find()
            ->where([
                'user_id' => $user->id,
                'is_current' => true,
                'league_id IS' => null,
                'tournament_id IS' => null,
            ])
            ->first();

        if (! $record) {
            return $this->errorResponse('No axe name found', 404);
        }

        if (! $axeNamesTable->delete($record)) {
            return $this->errorResponse('Failed to delete axe name', 500);
        }

        return $this->jsonResponse(['success' => true]);
    }
}
