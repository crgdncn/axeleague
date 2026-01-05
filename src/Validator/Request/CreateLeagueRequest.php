<?php

declare(strict_types=1);

namespace App\Validator\Request;

use Cake\I18n\DateTime;
use Cake\Validation\Validator;

/**
 * Validates league creation requests
 */
class CreateLeagueRequest extends RequestValidator
{
    protected function validationRules(Validator $validator): Validator
    {
        $validator
            ->requirePresence('name', 'create', 'League name is required')
            ->notEmptyString('name', 'League name cannot be empty')
            ->minLength('name', 3, 'League name must be at least 3 characters')
            ->maxLength('name', 100, 'League name cannot exceed 100 characters');

        $validator
            ->requirePresence('ruleset_id', 'create', 'Ruleset ID is required')
            ->integer('ruleset_id', 'Ruleset ID must be an integer')
            ->greaterThan('ruleset_id', 0, 'Ruleset ID must be a positive integer');

        $validator
            ->requirePresence('day_of_week', 'create', 'Day of week is required')
            ->inList('day_of_week', [
                'Sunday',
                'Monday',
                'Tuesday',
                'Wednesday',
                'Thursday',
                'Friday',
                'Saturday',
            ], 'Invalid day of week');

        $validator
            ->requirePresence('time', 'create', 'Time is required')
            ->notEmptyString('time', 'Time cannot be empty')
            ->time('time', 'Invalid time format (use HH:MM:SS)');

        $validator
            ->requirePresence('start_date', 'create', 'Start date is required')
            ->date('start_date', ['ymd'], 'Invalid start date format (use YYYY-MM-DD)');

        $validator
            ->requirePresence('end_date', 'create', 'End date is required')
            ->date('end_date', ['ymd'], 'Invalid end date format (use YYYY-MM-DD)');

        $validator
            ->requirePresence('duration', 'create', 'Duration is required')
            ->integer('duration', 'Duration must be an integer')
            ->greaterThan('duration', 0, 'Duration must be a positive integer');

        $validator
            ->requirePresence('is_marathon', 'create', 'Marathon flag is required')
            ->boolean('is_marathon', 'Marathon flag must be true or false');

        $validator
            ->requirePresence('cost', 'create', 'Cost is required')
            ->decimal('cost', null, 'Cost must be a valid decimal number')
            ->greaterThanOrEqual('cost', 0, 'Cost must be zero or positive');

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
        return [
            'name' => $data['name'],
            'ruleset_id' => (int) $data['ruleset_id'],
            'day_of_week' => $data['day_of_week'],
            'time' => $data['time'],
            'start_date' => new DateTime($data['start_date']),
            'end_date' => new DateTime($data['end_date']),
            'duration' => (int) $data['duration'],
            'is_marathon' => filter_var($data['is_marathon'], FILTER_VALIDATE_BOOLEAN),
            'cost' => (float) $data['cost'],
            'min_players' => isset($data['min_players']) && $data['min_players'] !== '' ? (int) $data['min_players'] : null,
            'max_players' => isset($data['max_players']) && $data['max_players'] !== '' ? (int) $data['max_players'] : null,
        ];
    }
}
