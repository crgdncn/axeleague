<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates move match requests
 */
class MoveMatchRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('match_id', 'create', 'Match ID is required')
            ->integer('match_id', 'Match ID must be an integer')
            ->greaterThan('match_id', 0, 'Match ID must be a positive integer');

        $validator
            ->requirePresence('week_id', 'create', 'Week ID is required')
            ->integer('week_id', 'Week ID must be an integer')
            ->greaterThan('week_id', 0, 'Week ID must be a positive integer');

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
            'match_id' => (int) $data['match_id'],
            'week_id' => (int) $data['week_id'],
        ];
    }
}
