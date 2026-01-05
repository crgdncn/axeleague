<?php

declare(strict_types=1);

namespace App\Service\Entity;

use Cake\ORM\Locator\LocatorAwareTrait;

class RulesetService
{
    use LocatorAwareTrait;

    public function getRulesets(): array
    {
        $rulesetsTable = $this->fetchTable('Rulesets');

        return $rulesetsTable->find()
            ->where(['is_active' => true])
            ->orderBy(['name' => 'ASC'])
            ->toArray();
    }

    public function getRuleset(int $id): object
    {
        $rulesetsTable = $this->fetchTable('Rulesets');

        return $rulesetsTable->get($id);
    }

    public function createRuleset(
        string $name,
        ?string $description,
        int $bullseyePoints,
        int $middleRingPoints,
        int $outerRingPoints,
        int $clutchOuterPoints,
        int $clutchInnerPoints,
        bool $allowsLineScoring,
        int $blackRedLinePoints = 0,
        int $redBlueLinePoints = 0,
        bool $isActive = true,
    ): object {
        $rulesetsTable = $this->fetchTable('Rulesets');

        $data = [
            'name' => $name,
            'description' => $description,
            'bullseye_points' => $bullseyePoints,
            'middle_ring_points' => $middleRingPoints,
            'outer_ring_points' => $outerRingPoints,
            'clutch_outer_points' => $clutchOuterPoints,
            'clutch_inner_points' => $clutchInnerPoints,
            'allows_line_scoring' => $allowsLineScoring,
            'black_red_line_points' => $blackRedLinePoints,
            'red_blue_line_points' => $redBlueLinePoints,
            'is_active' => $isActive,
        ];

        $ruleset = $rulesetsTable->newEntity($data);

        if (! $rulesetsTable->save($ruleset)) {
            throw new \RuntimeException('Failed to create ruleset');
        }

        return $ruleset;
    }

    public function updateRuleset(
        int $id,
        string $name,
        ?string $description,
        int $bullseyePoints,
        int $middleRingPoints,
        int $outerRingPoints,
        int $clutchOuterPoints,
        int $clutchInnerPoints,
        bool $allowsLineScoring,
        int $blackRedLinePoints = 0,
        int $redBlueLinePoints = 0,
        bool $isActive = true,
    ): object {
        $rulesetsTable = $this->fetchTable('Rulesets');
        $ruleset = $rulesetsTable->get($id);

        $data = [
            'name' => $name,
            'description' => $description,
            'bullseye_points' => $bullseyePoints,
            'middle_ring_points' => $middleRingPoints,
            'outer_ring_points' => $outerRingPoints,
            'clutch_outer_points' => $clutchOuterPoints,
            'clutch_inner_points' => $clutchInnerPoints,
            'allows_line_scoring' => $allowsLineScoring,
            'black_red_line_points' => $blackRedLinePoints,
            'red_blue_line_points' => $redBlueLinePoints,
            'is_active' => $isActive,
        ];

        $ruleset = $rulesetsTable->patchEntity($ruleset, $data);

        if (! $rulesetsTable->save($ruleset)) {
            throw new \RuntimeException('Failed to update ruleset');
        }

        return $ruleset;
    }

    public function disableRuleset(int $id): bool
    {
        $rulesetsTable = $this->fetchTable('Rulesets');
        $ruleset = $rulesetsTable->get($id);
        $ruleset->is_active = false;

        if (! $rulesetsTable->save($ruleset)) {
            throw new \RuntimeException('Failed to disable ruleset');
        }

        return true;
    }

    public function enableRuleset(int $id): bool
    {
        $rulesetsTable = $this->fetchTable('Rulesets');
        $ruleset = $rulesetsTable->get($id);
        $ruleset->is_active = true;

        if (! $rulesetsTable->save($ruleset)) {
            throw new \RuntimeException('Failed to enable ruleset');
        }

        return true;
    }
}
