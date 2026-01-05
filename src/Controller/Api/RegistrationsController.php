<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Exception\ValidationException;
use App\Service\Entity\QuickRegisterService;
use App\Service\Entity\RegistrationService;
use App\Validator\Request\CreateRegistrationRequest;
use App\Validator\Request\MoveRegistrationsRequest;
use App\Validator\Request\QuickRegisterRequest;
use Cake\Http\Response;

class RegistrationsController extends ApiController
{
    public function index(RegistrationService $registrationService): Response
    {
        $user = $this->getCurrentUser();
        $registrations = $registrationService->getRegistrations($user);

        return $this->jsonResponse(['registrations' => $registrations]);
    }

    public function add(
        RegistrationService $registrationService,
        CreateRegistrationRequest $validator,
    ): Response {
        try {
            $validated = $validator->validate($this->request->getData());

            $user = $this->getCurrentUser();

            $registration = $registrationService->createRegistration(
                userId: $user->id,
                leagueId: $validated['league_id'],
                amount: $validated['amount'],
                status: $validated['status'] ?? 'pending',
            );

            return $this->jsonResponse(['registration' => $registration], 201);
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

    public function approve($id, RegistrationService $registrationService): Response
    {
        $this->requireAdmin();

        try {
            $registration = $registrationService->approveRegistration((int) $id);

            return $this->jsonResponse(['registration' => $registration]);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function reject($id, RegistrationService $registrationService): Response
    {
        $this->requireAdmin();

        try {
            $registration = $registrationService->rejectRegistration((int) $id);

            return $this->jsonResponse(['registration' => $registration]);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function delete($id, RegistrationService $registrationService): Response
    {
        $this->requireAdmin();

        try {
            $registrationService->deleteRegistration((int) $id);

            return $this->jsonResponse(['success' => true]);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function move(
        RegistrationService $registrationService,
        MoveRegistrationsRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            $updated = $registrationService->moveRegistrations(
                $validated['registration_ids'],
                $validated['target_league_id'],
            );

            return $this->jsonResponse(['registrations' => $updated]);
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

    public function quickRegister(
        QuickRegisterService $quickRegisterService,
        QuickRegisterRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            $result = $quickRegisterService->quickRegister(
                $validated['email'],
                $validated['name'],
                $validated['league_id'],
                $validated['auto_approve'],
            );

            return $this->jsonResponse($result, 201);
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
}
