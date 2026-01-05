<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class ThrowsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('throws');
        $this->setEntityClass('Turn');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Rounds', [
            'foreignKey' => 'round_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Players', [
            'className' => 'Users',
            'foreignKey' => 'player_id',
            'joinType' => 'INNER',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->integer('round_id')
            ->requirePresence('round_id', 'create')
            ->notEmptyString('round_id');

        $validator
            ->integer('player_id')
            ->requirePresence('player_id', 'create')
            ->notEmptyString('player_id');

        $validator
            ->integer('throw_number')
            ->requirePresence('throw_number', 'create')
            ->notEmptyString('throw_number');

        $validator
            ->scalar('target_zone')
            ->requirePresence('target_zone', 'create')
            ->notEmptyString('target_zone');

        $validator
            ->boolean('is_clutch_attempt')
            ->notEmptyString('is_clutch_attempt');

        $validator
            ->integer('points')
            ->requirePresence('points', 'create')
            ->notEmptyString('points');

        return $validator;
    }
}
