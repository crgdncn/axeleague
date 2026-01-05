<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\I18n\DateTime;
use Cake\Validation\Validator;

/**
 * Validates blackout date update requests
 */
class UpdateBlackoutDateRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->notEmptyString('name', 'Name cannot be empty')
            ->minLength('name', 3, 'Name must be at least 3 characters')
            ->maxLength('name', 100, 'Name cannot exceed 100 characters')
            ->allowEmptyString('name');

        $validator
            ->notEmptyString('description', 'Description cannot be empty')
            ->maxLength('description', 500, 'Description cannot exceed 500 characters')
            ->allowEmptyString('description');

        $validator
            ->date('start_date', ['ymd'], 'Invalid start date format (use YYYY-MM-DD)')
            ->allowEmptyString('start_date');

        $validator
            ->date('end_date', ['ymd'], 'Invalid end date format (use YYYY-MM-DD)')
            ->allowEmptyString('end_date');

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

        if (isset($data['name'])) {
            $transformed['name'] = $data['name'];
        }

        if (isset($data['description'])) {
            $transformed['description'] = $data['description'];
        }

        if (isset($data['start_date']) && $data['start_date'] !== '') {
            $transformed['start_date'] = new DateTime($data['start_date']);
        }

        if (isset($data['end_date']) && $data['end_date'] !== '') {
            $transformed['end_date'] = new DateTime($data['end_date']);
        }

        if (isset($data['is_active']) && $data['is_active'] !== '') {
            $transformed['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        return $transformed;
    }
}
