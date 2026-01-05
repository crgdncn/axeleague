<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class WeeksTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('weeks');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Leagues', [
            'foreignKey' => 'league_id',
            'joinType' => 'INNER',
        ]);

        $this->hasMany('Matches', [
            'foreignKey' => 'week_id',
        ]);

        $this->hasMany('DayLanes', [
            'foreignKey' => 'week_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->integer('league_id')
            ->requirePresence('league_id', 'create')
            ->notEmptyString('league_id');

        $validator
            ->integer('week_number')
            ->allowEmptyString('week_number'); // Allow null for week-off markers

        $validator
            ->date('scheduled_date')
            ->requirePresence('scheduled_date', 'create')
            ->notEmptyDate('scheduled_date');

        $validator
            ->boolean('is_week_off')
            ->notEmptyString('is_week_off');

        $validator
            ->scalar('week_off_reason')
            ->maxLength('week_off_reason', 255)
            ->allowEmptyString('week_off_reason');

        return $validator;
    }
}
