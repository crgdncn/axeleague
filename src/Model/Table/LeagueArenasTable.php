<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class LeagueArenasTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('league_arenas');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->belongsTo('Leagues', [
            'foreignKey' => 'league_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Arenas', [
            'foreignKey' => 'arena_id',
            'joinType' => 'INNER',
        ]);

        $this->addBehavior('Timestamp', [
            'events' => [
                'Model.beforeSave' => [
                    'created' => 'new',
                ],
            ],
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('league_id')
            ->requirePresence('league_id', 'create')
            ->notEmptyString('league_id');

        $validator
            ->integer('arena_id')
            ->requirePresence('arena_id', 'create')
            ->notEmptyString('arena_id');

        return $validator;
    }
}
