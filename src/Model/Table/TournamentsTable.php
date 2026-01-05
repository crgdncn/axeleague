<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class TournamentsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('tournaments');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Leagues', [
            'foreignKey' => 'league_id',
            'joinType' => 'INNER',
        ]);

        $this->hasMany('TournamentParticipants', [
            'foreignKey' => 'tournament_id',
            'dependent' => true,
        ]);

        $this->hasMany('TournamentBrackets', [
            'foreignKey' => 'tournament_id',
            'dependent' => true,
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
            ->integer('max_participants')
            ->requirePresence('max_participants', 'create')
            ->notEmptyString('max_participants')
            ->greaterThanOrEqual('max_participants', 2)
            ->lessThanOrEqual('max_participants', 64);

        $validator
            ->integer('actual_participants')
            ->requirePresence('actual_participants', 'create')
            ->notEmptyString('actual_participants')
            ->greaterThanOrEqual('actual_participants', 2);

        $validator
            ->scalar('status')
            ->notEmptyString('status')
            ->inList('status', ['pending', 'in_progress', 'completed', 'cancelled']);

        $validator
            ->dateTime('starts_at')
            ->allowEmptyDateTime('starts_at');

        $validator
            ->dateTime('completed_at')
            ->allowEmptyDateTime('completed_at');

        return $validator;
    }
}
