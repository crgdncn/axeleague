<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates GET /matches query parameters
 */
class GetMatchesRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->allowEmptyString('league_id')
            ->integer('league_id', 'League ID must be an integer')
            ->greaterThan('league_id', 0, 'League ID must be a positive integer');

        $validator
            ->allowEmptyString('week_id')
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
            'league_id' => isset($data['league_id']) && $data['league_id'] !== '' ? (int) $data['league_id'] : null,
            'week_id' => isset($data['week_id']) && $data['week_id'] !== '' ? (int) $data['week_id'] : null,
        ];
    }
}
