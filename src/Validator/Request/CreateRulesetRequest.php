<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates ruleset creation requests
 */
class CreateRulesetRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('name', 'create', 'Ruleset name is required')
            ->notEmptyString('name', 'Ruleset name cannot be empty')
            ->minLength('name', 3, 'Ruleset name must be at least 3 characters')
            ->maxLength('name', 100, 'Ruleset name cannot exceed 100 characters');

        $validator
            ->notEmptyString('description', 'Description cannot be empty')
            ->maxLength('description', 500, 'Description cannot exceed 500 characters')
            ->allowEmptyString('description');

        $validator
            ->requirePresence('bullseye_points', 'create', 'Bullseye points is required')
            ->integer('bullseye_points', 'Bullseye points must be an integer')
            ->greaterThanOrEqual('bullseye_points', 0, 'Bullseye points must be zero or positive');

        $validator
            ->requirePresence('middle_ring_points', 'create', 'Middle ring points is required')
            ->integer('middle_ring_points', 'Middle ring points must be an integer')
            ->greaterThanOrEqual('middle_ring_points', 0, 'Middle ring points must be zero or positive');

        $validator
            ->requirePresence('outer_ring_points', 'create', 'Outer ring points is required')
            ->integer('outer_ring_points', 'Outer ring points must be an integer')
            ->greaterThanOrEqual('outer_ring_points', 0, 'Outer ring points must be zero or positive');

        $validator
            ->requirePresence('clutch_outer_points', 'create', 'Clutch outer points is required')
            ->integer('clutch_outer_points', 'Clutch outer points must be an integer')
            ->greaterThanOrEqual('clutch_outer_points', 0, 'Clutch outer points must be zero or positive');

        $validator
            ->requirePresence('clutch_inner_points', 'create', 'Clutch inner points is required')
            ->integer('clutch_inner_points', 'Clutch inner points must be an integer')
            ->greaterThanOrEqual('clutch_inner_points', 0, 'Clutch inner points must be zero or positive');

        $validator
            ->requirePresence('allows_line_scoring', 'create', 'Line scoring flag is required')
            ->boolean('allows_line_scoring', 'Line scoring flag must be true or false');

        $validator
            ->integer('black_red_line_points', 'Black/red line points must be an integer')
            ->greaterThanOrEqual('black_red_line_points', 0, 'Black/red line points must be zero or positive')
            ->allowEmptyString('black_red_line_points');

        $validator
            ->integer('red_blue_line_points', 'Red/blue line points must be an integer')
            ->greaterThanOrEqual('red_blue_line_points', 0, 'Red/blue line points must be zero or positive')
            ->allowEmptyString('red_blue_line_points');

        $validator
            ->boolean('is_active', 'Active flag must be true or false')
            ->allowEmptyString('is_active');

        return $validator;
    }

    /**
     * Transform validated data to correct types
     *
     * @param array $data Validated data
     * @return array Transformed data with correct types
     */
    protected function transform(array $data): array
    {
        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'bullseye_points' => (int) $data['bullseye_points'],
            'middle_ring_points' => (int) $data['middle_ring_points'],
            'outer_ring_points' => (int) $data['outer_ring_points'],
            'clutch_outer_points' => (int) $data['clutch_outer_points'],
            'clutch_inner_points' => (int) $data['clutch_inner_points'],
            'allows_line_scoring' => filter_var($data['allows_line_scoring'], FILTER_VALIDATE_BOOLEAN),
            'black_red_line_points' => isset($data['black_red_line_points']) && $data['black_red_line_points'] !== '' ? (int) $data['black_red_line_points'] : 0,
            'red_blue_line_points' => isset($data['red_blue_line_points']) && $data['red_blue_line_points'] !== '' ? (int) $data['red_blue_line_points'] : 0,
            'is_active' => isset($data['is_active']) && $data['is_active'] !== '' ? filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) : true,
        ];
    }
}
