<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Exception\ValidationException;
use App\Job\SendPasswordChangedEmailJob;
use App\Service\ApiAuthService;
use App\Service\Entity\EmailVerificationService;
use App\Service\Entity\UserService;
use App\Service\QueueService;
use App\Validator\Request\ChangePasswordRequest;
use App\Validator\Request\LoginRequest;
use App\Validator\Request\RegisterRequest;
use App\Validator\Request\ResendVerificationRequest;
use App\Validator\Request\UpdateEmailRequest;
use Cake\Http\Response;

class AuthController extends ApiController
{
    public function login(
        ApiAuthService $apiAuthService,
        LoginRequest $validator,
    ): Response {
        try {
            $validated = $validator->validate($this->request->getData());

            $result = $apiAuthService->authenticate($validated['email'], $validated['password']);

            return $this->jsonResponse($result, 200);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 401);
        }
    }

    public function register(
        ApiAuthService $apiAuthService,
        RegisterRequest $validator,
    ): Response {
        try {
            $validated = $validator->validate($this->request->getData());

            $result = $apiAuthService->registerUser(...$validated);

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

    public function me(ApiAuthService $apiAuthService): Response
    {
        $currentUser = $this->getCurrentUser();

        return $this->jsonResponse([
            'user' => $apiAuthService->userData($currentUser),
        ]);
    }

    /**
     * Verify email address using verification token (PUBLIC endpoint)
     */
    public function verifyEmail(EmailVerificationService $emailService): Response
    {
        $token = $this->request->getQuery('token');

        if (empty($token)) {
            return $this->errorResponse('Verification token is required');
        }

        $result = $emailService->verifyEmail($token);

        if (!$result['success']) {
            $statusCode = isset($result['email']) ? 410 : 400; // 410 Gone if expired with email

            return $this->jsonResponse([
                'success' => false,
                'message' => $result['message'],
                'email' => $result['email'] ?? null,
            ], $statusCode);
        }

        return $this->jsonResponse([
            'success' => true,
            'message' => $result['message'],
        ], 200);
    }

    /**
     * Resend verification email (PUBLIC endpoint)
     */
    public function resendVerification(
        EmailVerificationService $emailService,
        ResendVerificationRequest $validator,
    ): Response {
        try {
            $validated = $validator->validate($this->request->getData());

            // Always return success to prevent email enumeration
            try {
                $emailService->resendVerificationEmail($validated['email']);
            } catch (\Exception $e) {
                // Log error but don't expose to client
                // Still return success to prevent email enumeration
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => 'If an account exists with this email, a verification email has been sent.',
            ]);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        }
    }

    /**
     * Update email address (PROTECTED endpoint)
     */
    public function updateEmail(
        EmailVerificationService $emailService,
        UpdateEmailRequest $validator,
    ): Response {
        try {
            $validated = $validator->validate($this->request->getData());

            $currentUser = $this->getCurrentUser();
            $usersTable = $this->fetchTable('Users');
            $user = $usersTable->get($currentUser->id);

            $result = $emailService->initiateEmailChange($user, $validated['email']);

            if (!$result['success']) {
                return $this->errorResponse($result['message'], 422);
            }

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Verification email sent to new address. Your old email will continue to work until you verify the new one.',
            ], 200);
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
            return $this->errorResponse('Failed to update email', 500);
        }
    }

    /**
     * Change password (PROTECTED endpoint)
     */
    public function changePassword(
        ApiAuthService $apiAuthService,
        ChangePasswordRequest $validator,
        UserService $userService,
        QueueService $queueService,
    ): Response {
        try {

            $validated = $validator->validate($this->request->getData());
            $currentUser = $this->getCurrentUser();

            $userService->changePassword(
                $currentUser->id,
                $validated['current_password'],
                $validated['new_password'],
            );

            // Queue notification email
            $queueService->push(SendPasswordChangedEmailJob::class, [
                'email' => $currentUser->email,
                'name' => $currentUser->name ?? 'User',
            ]);

            return $this->jsonResponse([
                'success' => true,
                'message' => 'Password changed successfully',
                'user' => $apiAuthService->userData($currentUser),
            ], 200);
        } catch (ValidationException $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422,
                'VALIDATION_ERROR',
                ['errors' => $e->getErrors()],
            );
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), (int) $e->getCode());
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to change password', 500);
        }
    }
}
