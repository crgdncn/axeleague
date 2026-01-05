<?php

declare(strict_types=1);

namespace App\Validator\Request;

use App\Exception\ValidationException;
use App\Model\Enum\LeagueStatus;
use Cake\Validation\Validator;

class GetLeaguesRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->allowEmptyString('status')
            ->inList('status', ['upcoming', 'active', 'completed'], 'Status must be one of: upcoming, active, completed');

        $validator
            ->allowEmptyString('page')
            ->integer('page', 'Page must be an integer')
            ->greaterThan('page', 0, 'Page must be greater than 0');

        $validator
            ->allowEmptyString('per_page')
            ->integer('per_page', 'Per page must be an integer')
            ->greaterThan('per_page', 0, 'Per page must be greater than 0')
            ->lessThanOrEqual('per_page', 100, 'Per page cannot exceed 100');

        return $validator;
    }

    /**
     * Transform validated data - convert status string to enum
     *
     * @param array $data Validated data
     * @return array Transformed data with status as LeagueStatus enum or null
     * @throws ValidationException If status string cannot be converted to enum
     */
    public function validate(array $data): array
    {
        $validated = parent::validate($data);

        // Convert status string to enum
        if (isset($validated['status'])) {
            try {
                $validated['status'] = LeagueStatus::from($validated['status']);
            } catch (\ValueError $e) {
                throw new ValidationException([
                    'status' => ['Status must be one of: upcoming, active, completed'],
                ]);
            }
        } else {
            $validated['status'] = null;
        }

        return $validated;
    }
}
