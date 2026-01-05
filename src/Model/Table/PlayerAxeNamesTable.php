<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class PlayerAxeNamesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('player_axe_names');
        $this->setDisplayField('axe_name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Users', [
            'foreignKey' => 'user_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Leagues', [
            'foreignKey' => 'league_id',
            'joinType' => 'LEFT',
        ]);

        $this->belongsTo('Tournaments', [
            'foreignKey' => 'tournament_id',
            'joinType' => 'LEFT',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->integer('user_id')
            ->requirePresence('user_id', 'create')
            ->notEmptyString('user_id');

        $validator
            ->scalar('axe_name')
            ->maxLength('axe_name', 100)
            ->requirePresence('axe_name', 'create')
            ->notEmptyString('axe_name')
            ->add('axe_name', 'minLength', [
                'rule' => ['minLength', 2],
                'message' => 'Axe name must be at least 2 characters',
            ]);

        $validator
            ->integer('league_id')
            ->allowEmptyString('league_id');

        $validator
            ->integer('tournament_id')
            ->allowEmptyString('tournament_id');

        $validator
            ->boolean('is_current')
            ->allowEmptyString('is_current');

        $validator
            ->boolean('is_locked')
            ->allowEmptyString('is_locked');

        return $validator;
    }
}
