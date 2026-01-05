<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class TournamentParticipantsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('tournament_participants');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Tournaments', [
            'foreignKey' => 'tournament_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('MarkedAbsentBy', [
            'className' => 'Users',
            'foreignKey' => 'marked_absent_by',
            'joinType' => 'LEFT',
            'propertyName' => 'marked_absent_by_user',
        ]);

        $this->hasMany('ParticipantBrackets', [
            'className' => 'TournamentBrackets',
            'foreignKey' => 'participant1_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->integer('tournament_id')
            ->requirePresence('tournament_id', 'create')
            ->notEmptyString('tournament_id');

        $validator
            ->integer('user_id')
            ->requirePresence('user_id', 'create')
            ->notEmptyString('user_id');

        $validator
            ->integer('seed_position')
            ->requirePresence('seed_position', 'create')
            ->notEmptyString('seed_position')
            ->greaterThanOrEqual('seed_position', 1);

        $validator
            ->boolean('is_absent')
            ->notEmptyString('is_absent');

        $validator
            ->integer('marked_absent_by')
            ->allowEmptyString('marked_absent_by');

        $validator
            ->dateTime('marked_absent_at')
            ->allowEmptyDateTime('marked_absent_at');

        $validator
            ->integer('final_placement')
            ->allowEmptyString('final_placement')
            ->greaterThanOrEqual('final_placement', 1);

        return $validator;
    }
}
