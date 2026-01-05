<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Exception\ValidationException;
use App\Service\Entity\ThrowService;
use App\Validator\Request\CorrectThrowRequest;
use Cake\Http\Response;

class ThrowsController extends ApiController
{
    public function correct(
        $id,
        ThrowService $throwService,
        CorrectThrowRequest $validator,
    ): Response {
        try {
            $validated = $validator->validate($this->request->getData());

            $user = $this->getCurrentUser();

            $throw = $throwService->correctThrow(
                (int) $id,
                $validated['target_zone'],
                $validated['is_clutch_attempt'],
                $user,
            );

            return $this->jsonResponse([
                'success' => true,
                'throw' => $throw,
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
            $statusCode = $e instanceof \Cake\Http\Exception\ForbiddenException ? 403 : 400;

            return $this->errorResponse($e->getMessage(), $statusCode);
        }
    }

    public function adminCorrect(
        $id,
        ThrowService $throwService,
        CorrectThrowRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            $user = $this->getCurrentUser();

            $throw = $throwService->adminCorrectThrow(
                (int) $id,
                $validated['target_zone'],
                $validated['is_clutch_attempt'],
                $user,
            );

            return $this->jsonResponse([
                'success' => true,
                'throw' => $throw,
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
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function delete($id, ThrowService $throwService): Response
    {
        $user = $this->getCurrentUser();

        try {
            $throwService->deleteThrow((int) $id, $user);

            return $this->jsonResponse(['success' => true]);
        } catch (\Exception $e) {
            $statusCode = $e instanceof \Cake\Http\Exception\ForbiddenException ? 403 : 400;

            return $this->errorResponse($e->getMessage(), $statusCode);
        }
    }
}
