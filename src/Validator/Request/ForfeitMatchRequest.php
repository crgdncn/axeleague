<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates match forfeit requests
 */
class ForfeitMatchRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('forfeit_player_id', 'create', 'Forfeit player ID is required')
            ->integer('forfeit_player_id', 'Forfeit player ID must be an integer')
            ->greaterThan('forfeit_player_id', 0, 'Forfeit player ID must be a positive integer');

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
            'forfeit_player_id' => (int) $data['forfeit_player_id'],
        ];
    }
}
