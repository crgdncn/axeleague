<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class UsersTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('users');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->hasMany('Registrations', [
            'foreignKey' => 'user_id',
        ]);

        $this->hasMany('LeagueRunners', [
            'foreignKey' => 'user_id',
        ]);

        $this->hasMany('PlayerStatistics', [
            'foreignKey' => 'user_id',
        ]);

        $this->hasMany('PlayerAxeNames', [
            'foreignKey' => 'user_id',
        ]);

        $this->hasMany('MatchesAsPlayer1', [
            'className' => 'Matches',
            'foreignKey' => 'player1_id',
        ]);

        $this->hasMany('MatchesAsPlayer2', [
            'className' => 'Matches',
            'foreignKey' => 'player2_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->email('email')
            ->requirePresence('email', 'create')
            ->notEmptyString('email')
            ->add('email', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('password')
            ->maxLength('password', 255)
            ->requirePresence('password', 'create')
            ->notEmptyString('password');

        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->allowEmptyString('name');

        $validator
            ->scalar('role')
            ->notEmptyString('role');

        $validator
            ->boolean('is_active')
            ->allowEmptyString('is_active');

        $validator
            ->boolean('email_verified')
            ->allowEmptyString('email_verified');

        $validator
            ->dateTime('email_verified_at')
            ->allowEmptyDateTime('email_verified_at');

        $validator
            ->scalar('verification_token')
            ->maxLength('verification_token', 255)
            ->allowEmptyString('verification_token');

        $validator
            ->dateTime('verification_token_expires_at')
            ->allowEmptyDateTime('verification_token_expires_at');

        $validator
            ->email('pending_email')
            ->allowEmptyString('pending_email');

        $validator
            ->boolean('must_change_password')
            ->allowEmptyString('must_change_password');

        return $validator;
    }
}
