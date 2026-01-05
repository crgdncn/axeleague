<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class LeaguesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('leagues');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Rulesets', [
            'foreignKey' => 'ruleset_id',
            'joinType' => 'INNER',
        ]);

        $this->hasMany('Registrations', [
            'foreignKey' => 'league_id',
        ]);

        $this->hasMany('Weeks', [
            'foreignKey' => 'league_id',
        ]);

        $this->hasMany('Matches', [
            'foreignKey' => 'league_id',
        ]);

        $this->hasMany('LeagueRunners', [
            'foreignKey' => 'league_id',
        ]);

        $this->hasMany('PlayerStatistics', [
            'foreignKey' => 'league_id',
        ]);

        $this->belongsToMany('Arenas', [
            'foreignKey' => 'league_id',
            'targetForeignKey' => 'arena_id',
            'joinTable' => 'league_arenas',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->requirePresence('name', 'create')
            ->notEmptyString('name');

        $validator
            ->scalar('day_of_week')
            ->requirePresence('day_of_week', 'create')
            ->notEmptyString('day_of_week');

        $validator
            ->time('time')
            ->requirePresence('time', 'create')
            ->notEmptyTime('time');

        $validator
            ->date('start_date')
            ->requirePresence('start_date', 'create')
            ->notEmptyDate('start_date');

        $validator
            ->date('end_date')
            ->requirePresence('end_date', 'create')
            ->notEmptyDate('end_date');

        $validator
            ->integer('duration')
            ->requirePresence('duration', 'create')
            ->notEmptyString('duration')
            ->greaterThanOrEqual('duration', 1)
            ->lessThanOrEqual('duration', 8);

        $validator
            ->boolean('is_marathon')
            ->notEmptyString('is_marathon');

        $validator
            ->decimal('cost')
            ->requirePresence('cost', 'create')
            ->notEmptyString('cost');

        $validator
            ->integer('min_players')
            ->greaterThanOrEqual('min_players', 1)
            ->allowEmptyString('min_players');

        $validator
            ->integer('max_players')
            ->notEmptyString('max_players');

        return $validator;
    }
}
