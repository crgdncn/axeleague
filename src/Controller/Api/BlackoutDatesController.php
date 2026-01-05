<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Exception\ValidationException;
use App\Service\Entity\BlackoutDateService;
use App\Validator\Request\CreateBlackoutDateRequest;
use App\Validator\Request\UpdateBlackoutDateRequest;
use Cake\Http\Response;

class BlackoutDatesController extends ApiController
{
    public function index(): Response
    {
        $blackoutDates = $this->BlackoutDates->find()
            ->orderBy(['start_date' => 'ASC'])
            ->toArray();

        return $this->jsonResponse(['blackout_dates' => $blackoutDates]);
    }

    public function view($id): Response
    {
        $blackoutDate = $this->BlackoutDates->get($id);

        return $this->jsonResponse(['blackout_date' => $blackoutDate]);
    }

    public function add(
        BlackoutDateService $blackoutDateService,
        CreateBlackoutDateRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            $blackoutDate = $blackoutDateService->createBlackoutDate(
                name: $validated['name'],
                description: $validated['description'],
                startDate: $validated['start_date'],
                endDate: $validated['end_date'],
                isActive: $validated['is_active'],
            );

            return $this->jsonResponse(['blackout_date' => $blackoutDate], 201);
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

    public function edit(
        $id,
        BlackoutDateService $blackoutDateService,
        UpdateBlackoutDateRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            // Get existing blackout date for defaults
            try {
                $existingBlackoutDate = $this->BlackoutDates->get($id);
            } catch (\Exception $e) {
                return $this->errorResponse('Blackout date not found', 404);
            }

            $blackoutDate = $blackoutDateService->updateBlackoutDate(
                id: (int) $id,
                name: $validated['name'] ?? $existingBlackoutDate->name,
                description: $validated['description'] ?? $existingBlackoutDate->description,
                startDate: $validated['start_date'] ?? $existingBlackoutDate->start_date,
                endDate: $validated['end_date'] ?? $existingBlackoutDate->end_date,
                isActive: $validated['is_active'] ?? $existingBlackoutDate->is_active,
            );

            return $this->jsonResponse(['blackout_date' => $blackoutDate]);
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

    public function delete($id, BlackoutDateService $blackoutDateService): Response
    {
        $this->requireAdmin();

        try {
            $blackoutDateService->deleteBlackoutDate((int) $id);

            return $this->jsonResponse(['success' => true]);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }
}
