<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates ruleset update requests
 */
class UpdateRulesetRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->notEmptyString('name', 'Ruleset name cannot be empty')
            ->minLength('name', 3, 'Ruleset name must be at least 3 characters')
            ->maxLength('name', 100, 'Ruleset name cannot exceed 100 characters')
            ->allowEmptyString('name');

        $validator
            ->notEmptyString('description', 'Description cannot be empty')
            ->maxLength('description', 500, 'Description cannot exceed 500 characters')
            ->allowEmptyString('description');

        $validator
            ->integer('bullseye_points', 'Bullseye points must be an integer')
            ->greaterThanOrEqual('bullseye_points', 0, 'Bullseye points must be zero or positive')
            ->allowEmptyString('bullseye_points');

        $validator
            ->integer('middle_ring_points', 'Middle ring points must be an integer')
            ->greaterThanOrEqual('middle_ring_points', 0, 'Middle ring points must be zero or positive')
            ->allowEmptyString('middle_ring_points');

        $validator
            ->integer('outer_ring_points', 'Outer ring points must be an integer')
            ->greaterThanOrEqual('outer_ring_points', 0, 'Outer ring points must be zero or positive')
            ->allowEmptyString('outer_ring_points');

        $validator
            ->integer('clutch_outer_points', 'Clutch outer points must be an integer')
            ->greaterThanOrEqual('clutch_outer_points', 0, 'Clutch outer points must be zero or positive')
            ->allowEmptyString('clutch_outer_points');

        $validator
            ->integer('clutch_inner_points', 'Clutch inner points must be an integer')
            ->greaterThanOrEqual('clutch_inner_points', 0, 'Clutch inner points must be zero or positive')
            ->allowEmptyString('clutch_inner_points');

        $validator
            ->boolean('allows_line_scoring', 'Line scoring flag must be true or false')
            ->allowEmptyString('allows_line_scoring');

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
        $transformed = [];

        if (isset($data['name']) && $data['name'] !== '') {
            $transformed['name'] = $data['name'];
        }

        if (isset($data['description'])) {
            $transformed['description'] = $data['description'] !== '' ? $data['description'] : null;
        }

        if (isset($data['bullseye_points']) && $data['bullseye_points'] !== '') {
            $transformed['bullseye_points'] = (int) $data['bullseye_points'];
        }

        if (isset($data['middle_ring_points']) && $data['middle_ring_points'] !== '') {
            $transformed['middle_ring_points'] = (int) $data['middle_ring_points'];
        }

        if (isset($data['outer_ring_points']) && $data['outer_ring_points'] !== '') {
            $transformed['outer_ring_points'] = (int) $data['outer_ring_points'];
        }

        if (isset($data['clutch_outer_points']) && $data['clutch_outer_points'] !== '') {
            $transformed['clutch_outer_points'] = (int) $data['clutch_outer_points'];
        }

        if (isset($data['clutch_inner_points']) && $data['clutch_inner_points'] !== '') {
            $transformed['clutch_inner_points'] = (int) $data['clutch_inner_points'];
        }

        if (isset($data['allows_line_scoring']) && $data['allows_line_scoring'] !== '') {
            $transformed['allows_line_scoring'] = filter_var($data['allows_line_scoring'], FILTER_VALIDATE_BOOLEAN);
        }

        if (isset($data['black_red_line_points']) && $data['black_red_line_points'] !== '') {
            $transformed['black_red_line_points'] = (int) $data['black_red_line_points'];
        }

        if (isset($data['red_blue_line_points']) && $data['red_blue_line_points'] !== '') {
            $transformed['red_blue_line_points'] = (int) $data['red_blue_line_points'];
        }

        if (isset($data['is_active']) && $data['is_active'] !== '') {
            $transformed['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        return $transformed;
    }
}
