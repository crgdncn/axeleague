<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\Validation\Validator;

/**
 * Validates quick register requests for walk-in players
 *
 * Used by admin users to quickly register a player for a league
 */
class QuickRegisterRequest extends RequestValidator
{
    /**
     * Define validation rules
     *
     * @param Validator $validator CakePHP validator instance
     * @return Validator
     */
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->email('email', false, 'Please provide a valid email address')
            ->requirePresence('email', 'create', 'Email is required')
            ->notEmptyString('email', 'Email cannot be empty')
            ->maxLength('email', 255, 'Email cannot exceed 255 characters');

        $validator
            ->requirePresence('name', 'create', 'Player name is required')
            ->notEmptyString('name', 'Player name cannot be empty')
            ->minLength('name', 2, 'Player name must be at least 2 characters')
            ->maxLength('name', 100, 'Player name cannot exceed 100 characters');

        $validator
            ->requirePresence('league_id', 'create', 'League ID is required')
            ->integer('league_id', 'League ID must be an integer')
            ->greaterThan('league_id', 0, 'League ID must be a positive integer');

        $validator
            ->boolean('auto_approve', 'Auto approve must be true or false')
            ->allowEmptyString('auto_approve');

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
            'email' => $data['email'],
            'name' => $data['name'],
            'league_id' => (int) $data['league_id'],
            'auto_approve' => isset($data['auto_approve']) && $data['auto_approve'] !== '' ? filter_var($data['auto_approve'], FILTER_VALIDATE_BOOLEAN) : false,
        ];
    }
}
