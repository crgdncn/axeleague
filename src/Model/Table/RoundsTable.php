<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class RoundsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('rounds');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Matches', [
            'foreignKey' => 'match_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Winner', [
            'className' => 'Users',
            'foreignKey' => 'winner_id',
        ]);

        $this->hasMany('Throws', [
            'foreignKey' => 'round_id',
        ]);

        $this->hasMany('RoundVersions', [
            'foreignKey' => 'round_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->integer('match_id')
            ->requirePresence('match_id', 'create')
            ->notEmptyString('match_id');

        $validator
            ->integer('round_number')
            ->requirePresence('round_number', 'create')
            ->notEmptyString('round_number');

        $validator
            ->integer('player1_score')
            ->notEmptyString('player1_score');

        $validator
            ->integer('player2_score')
            ->notEmptyString('player2_score');

        $validator
            ->boolean('is_tiebreak')
            ->notEmptyString('is_tiebreak');

        $validator
            ->boolean('is_complete')
            ->notEmptyString('is_complete');

        return $validator;
    }
}
