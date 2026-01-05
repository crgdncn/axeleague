<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class ScoringDevicesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('scoring_devices');
        $this->setDisplayField('device_name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Lanes', [
            'foreignKey' => 'lane_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->scalar('device_name')
            ->maxLength('device_name', 255)
            ->requirePresence('device_name', 'create')
            ->notEmptyString('device_name');

        $validator
            ->scalar('device_token')
            ->maxLength('device_token', 255)
            ->requirePresence('device_token', 'create')
            ->notEmptyString('device_token')
            ->add('device_token', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        return $validator;
    }
}
