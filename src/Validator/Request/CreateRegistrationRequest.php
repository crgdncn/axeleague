<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates player registration requests
 */
class CreateRegistrationRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('league_id', 'create', 'League ID is required')
            ->integer('league_id', 'League ID must be an integer')
            ->greaterThan('league_id', 0, 'League ID must be a positive integer');

        $validator
            ->requirePresence('amount', 'create', 'Amount is required')
            ->decimal('amount', null, 'Amount must be a valid decimal number')
            ->greaterThanOrEqual('amount', 0, 'Amount must be zero or positive');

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
            'league_id' => (int) $data['league_id'],
            'amount' => (float) $data['amount'],
        ];
    }
}
