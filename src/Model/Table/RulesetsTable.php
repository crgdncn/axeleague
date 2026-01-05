<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class RulesetsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('rulesets');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->hasMany('Leagues', [
            'foreignKey' => 'ruleset_id',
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
            ->notEmptyString('name')
            ->add('name', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('description')
            ->allowEmptyString('description');

        $validator
            ->integer('bullseye_points')
            ->requirePresence('bullseye_points', 'create')
            ->notEmptyString('bullseye_points');

        $validator
            ->integer('middle_ring_points')
            ->requirePresence('middle_ring_points', 'create')
            ->notEmptyString('middle_ring_points');

        $validator
            ->integer('outer_ring_points')
            ->requirePresence('outer_ring_points', 'create')
            ->notEmptyString('outer_ring_points');

        $validator
            ->integer('clutch_outer_points')
            ->requirePresence('clutch_outer_points', 'create')
            ->notEmptyString('clutch_outer_points');

        $validator
            ->integer('clutch_inner_points')
            ->requirePresence('clutch_inner_points', 'create')
            ->notEmptyString('clutch_inner_points');

        $validator
            ->boolean('allows_line_scoring')
            ->notEmptyString('allows_line_scoring');

        $validator
            ->boolean('is_active')
            ->notEmptyString('is_active');

        return $validator;
    }
}
