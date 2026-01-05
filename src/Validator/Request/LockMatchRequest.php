<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates match lock requests
 */
class LockMatchRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('lane_id', 'create', 'Lane ID is required')
            ->integer('lane_id', 'Lane ID must be an integer')
            ->greaterThan('lane_id', 0, 'Lane ID must be a positive integer');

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
            'lane_id' => (int) $data['lane_id'],
        ];
    }
}
