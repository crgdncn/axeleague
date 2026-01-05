<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Exception\ValidationException;
use App\Service\Entity\RulesetService;
use App\Validator\Request\CreateRulesetRequest;
use App\Validator\Request\UpdateRulesetRequest;
use Cake\Http\Response;

class RulesetsController extends ApiController
{
    public function index(RulesetService $rulesetService): Response
    {
        $rulesets = $rulesetService->getRulesets();

        return $this->jsonResponse(['rulesets' => $rulesets]);
    }

    public function view($id, RulesetService $rulesetService): Response
    {
        $ruleset = $rulesetService->getRuleset((int) $id);

        return $this->jsonResponse(['ruleset' => $ruleset]);
    }

    public function add(
        RulesetService $rulesetService,
        CreateRulesetRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            $ruleset = $rulesetService->createRuleset(
                name: $validated['name'],
                description: $validated['description'],
                bullseyePoints: $validated['bullseye_points'],
                middleRingPoints: $validated['middle_ring_points'],
                outerRingPoints: $validated['outer_ring_points'],
                clutchOuterPoints: $validated['clutch_outer_points'],
                clutchInnerPoints: $validated['clutch_inner_points'],
                allowsLineScoring: $validated['allows_line_scoring'],
                blackRedLinePoints: $validated['black_red_line_points'],
                redBlueLinePoints: $validated['red_blue_line_points'],
                isActive: $validated['is_active'],
            );

            return $this->jsonResponse(['ruleset' => $ruleset], 201);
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
        RulesetService $rulesetService,
        UpdateRulesetRequest $validator,
    ): Response {
        $this->requireAdmin();

        try {
            $validated = $validator->validate($this->request->getData());

            $ruleset = $rulesetService->updateRuleset(
                id: (int) $id,
                name: $validated['name'] ?? null,
                description: $validated['description'] ?? null,
                bullseyePoints: $validated['bullseye_points'] ?? null,
                middleRingPoints: $validated['middle_ring_points'] ?? null,
                outerRingPoints: $validated['outer_ring_points'] ?? null,
                clutchOuterPoints: $validated['clutch_outer_points'] ?? null,
                clutchInnerPoints: $validated['clutch_inner_points'] ?? null,
                allowsLineScoring: $validated['allows_line_scoring'] ?? null,
                blackRedLinePoints: $validated['black_red_line_points'] ?? null,
                redBlueLinePoints: $validated['red_blue_line_points'] ?? null,
                isActive: $validated['is_active'] ?? null,
            );

            return $this->jsonResponse(['ruleset' => $ruleset]);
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

    /**
     * @note This only disables the ruleset
     */
    public function delete($id, RulesetService $rulesetService): Response
    {
        $this->requireAdmin();

        try {
            $rulesetService->disableRuleset((int) $id);

            return $this->jsonResponse(['success' => true]);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    public function enableRuleset($id, RulesetService $rulesetService): Response
    {
        $this->requireAdmin();

        try {
            $rulesetService->enableRuleset((int) $id);

            return $this->jsonResponse(['success' => true]);
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }
}
