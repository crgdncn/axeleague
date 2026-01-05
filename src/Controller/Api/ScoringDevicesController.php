<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Exception\ValidationException;
use App\Service\Entity\ScoringDeviceService;
use App\Validator\Request\ExitScoringModeRequest;
use Cake\Http\Response;

class ScoringDevicesController extends ApiController
{
    public function index(): Response
    {
        $this->requireLeagueRunner();

        $query = $this->ScoringDevices->find()
            ->contain(['Lanes.Arenas'])
            ->where(['ScoringDevices.is_active' => true])
            ->orderBy(['ScoringDevices.id' => 'ASC']);

        try {
            $paginated = $this->paginate($query);

            return $this->paginatedResponse($paginated, 'devices');
        } catch (\Cake\Http\Exception\NotFoundException $e) {
            return $this->errorResponse('Invalid page requested', 404);
        }
    }

    public function enterScoringMode($id, ScoringDeviceService $scoringDeviceService): Response
    {
        $this->requireLeagueRunner();

        $user = $this->getCurrentUser();

        try {
            $device = $scoringDeviceService->enterScoringMode((int) $id, $user->id);

            return $this->jsonResponse(['device' => $device]);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function exitScoringMode(
        $id,
        ScoringDeviceService $scoringDeviceService,
        ExitScoringModeRequest $validator,
    ): Response {
        $this->requireLeagueRunner();

        try {
            $validated = $validator->validate($this->request->getData());

            $user = $this->getCurrentUser();

            $device = $scoringDeviceService->exitScoringMode(
                deviceId: (int) $id,
                password: $validated['password'],
                userId: $user->id,
            );

            return $this->jsonResponse(['device' => $device]);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (\RuntimeException $e) {
            $statusCode = $e->getMessage() === 'Invalid password' ? 401 : 400;

            return $this->errorResponse($e->getMessage(), $statusCode);
        }
    }

    public function current(ScoringDeviceService $scoringDeviceService): Response
    {
        // Get or create a default device for this session
        // In production, this would be based on device token or session ID
        $deviceId = 1; // Default device ID

        try {
            $devicesTable = $this->fetchTable('ScoringDevices');
            $device = $devicesTable->get($deviceId, contain: ['Lanes.Arenas']);

            return $this->jsonResponse(['device' => $device]);
        } catch (\Cake\Datasource\Exception\RecordNotFoundException $e) {
            return $this->errorResponse('No device found', 404);
        }
    }
}
