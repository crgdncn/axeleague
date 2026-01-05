<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\I18n\DateTime;
use Cake\Validation\Validator;

/**
 * Validates blackout date creation requests
 */
class CreateBlackoutDateRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence(
                'name',
                'create',
                'Name is required',
            )
            ->notEmptyString(
                'name',
                'Name cannot be empty',
            )
            ->minLength(
                'name',
                3,
                'Name must be at least 3 characters',
            )
            ->maxLength(
                'name',
                100,
                'Name cannot exceed 100 characters',
            );

        $validator
            ->notEmptyString(
                'description',
                'Description cannot be empty',
            )
            ->maxLength(
                'description',
                500,
                'Description cannot exceed 500 characters',
            )
            ->allowEmptyString('description');

        $validator
            ->requirePresence(
                'start_date',
                'create',
                'Start date is required',
            )
            ->date(
                'start_date',
                ['ymd'],
                'Invalid start date format (use YYYY-MM-DD)',
            );

        $validator
            ->requirePresence(
                'end_date',
                'create',
                'End date is required',
            )
            ->date(
                'end_date',
                ['ymd'],
                'Invalid end date format (use YYYY-MM-DD)',
            );

        $validator
            ->boolean(
                'is_active',
                'Active flag must be true or false',
            )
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
            'start_date' => new DateTime($data['start_date']),
            'end_date' => new DateTime($data['end_date']),
            'is_active' => isset($data['is_active']) && $data['is_active'] !== ''
                ? filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN)
                : true,
        ];
    }
}
