<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Exception\ValidationException;
use App\Service\Entity\UserService;
use App\Validator\Request\UpdateProfileRequest;
use Cake\Http\Response;

class UsersController extends ApiController
{
    /**
     * Update current user's profile
     *
     * @param UserService $userService User service
     * @param UpdateProfileRequest $validator Request validator
     * @return Response
     */
    public function updateProfile(
        UserService $userService,
        UpdateProfileRequest $validator,
    ): Response {
        try {
            $validated = $validator->validate($this->request->getData());

            $user = $this->getCurrentUser();

            $updatedUser = $userService->updateProfile(
                userId: $user->id,
                name: $validated['name'],
            );

            return $this->jsonResponse(['user' => $updatedUser]);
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
