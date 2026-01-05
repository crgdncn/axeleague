<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\I18n\DateTime;
use Cake\Validation\Validator;

/**
 * Validates league update requests
 */
class UpdateLeagueRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->notEmptyString('name', 'League name cannot be empty')
            ->minLength('name', 3, 'League name must be at least 3 characters')
            ->maxLength('name', 100, 'League name cannot exceed 100 characters')
            ->allowEmptyString('name');

        $validator
            ->integer('ruleset_id', 'Ruleset ID must be an integer')
            ->greaterThan('ruleset_id', 0, 'Ruleset ID must be a positive integer')
            ->allowEmptyString('ruleset_id');

        $validator
            ->inList('day_of_week', [
                'Sunday',
                'Monday',
                'Tuesday',
                'Wednesday',
                'Thursday',
                'Friday',
                'Saturday',
            ], 'Invalid day of week')
            ->allowEmptyString('day_of_week');

        $validator
            ->time('time', 'Invalid time format (use HH:MM:SS)')
            ->allowEmptyString('time');

        $validator
            ->date('start_date', ['ymd'], 'Invalid start date format (use YYYY-MM-DD)')
            ->allowEmptyString('start_date');

        $validator
            ->date('end_date', ['ymd'], 'Invalid end date format (use YYYY-MM-DD)')
            ->allowEmptyString('end_date');

        $validator
            ->integer('duration', 'Duration must be an integer')
            ->greaterThan('duration', 0, 'Duration must be a positive integer')
            ->allowEmptyString('duration');

        $validator
            ->boolean('is_marathon', 'Marathon flag must be true or false')
            ->allowEmptyString('is_marathon');

        $validator
            ->decimal('cost', null, 'Cost must be a valid decimal number')
            ->greaterThanOrEqual('cost', 0, 'Cost must be zero or positive')
            ->allowEmptyString('cost');

        $validator
            ->integer('min_players', 'Min players must be an integer')
            ->greaterThan('min_players', 0, 'Min players must be a positive integer')
            ->allowEmptyString('min_players');

        $validator
            ->integer('max_players', 'Max players must be an integer')
            ->greaterThan('max_players', 0, 'Max players must be a positive integer')
            ->allowEmptyString('max_players');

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

        if (isset($data['ruleset_id']) && $data['ruleset_id'] !== '') {
            $transformed['ruleset_id'] = (int) $data['ruleset_id'];
        }

        if (isset($data['day_of_week'])) {
            $transformed['day_of_week'] = $data['day_of_week'];
        }

        if (isset($data['time'])) {
            $transformed['time'] = $data['time'];
        }

        if (isset($data['start_date']) && $data['start_date'] !== '') {
            $transformed['start_date'] = new DateTime($data['start_date']);
        }

        if (isset($data['end_date']) && $data['end_date'] !== '') {
            $transformed['end_date'] = new DateTime($data['end_date']);
        }

        if (isset($data['duration']) && $data['duration'] !== '') {
            $transformed['duration'] = (int) $data['duration'];
        }

        if (isset($data['is_marathon']) && $data['is_marathon'] !== '') {
            $transformed['is_marathon'] = filter_var($data['is_marathon'], FILTER_VALIDATE_BOOLEAN);
        }

        if (isset($data['cost']) && $data['cost'] !== '') {
            $transformed['cost'] = (float) $data['cost'];
        }

        if (isset($data['min_players']) && $data['min_players'] !== '') {
            $transformed['min_players'] = (int) $data['min_players'];
        }

        if (isset($data['max_players']) && $data['max_players'] !== '') {
            $transformed['max_players'] = (int) $data['max_players'];
        }

        return $transformed;
    }
}
