<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Lanes Model
 *
 * Lanes represent individual throwing stations within an arena.
 * Each arena typically has 2 lanes.
 *
 * @property \App\Model\Table\ArenasTable&\Cake\ORM\Association\BelongsTo $Arenas
 * @property \App\Model\Table\MatchesTable&\Cake\ORM\Association\HasMany $Matches
 * @property \App\Model\Table\DayLanesTable&\Cake\ORM\Association\HasMany $DayLanes
 * @property \App\Model\Table\ScoringDevicesTable&\Cake\ORM\Association\HasMany $ScoringDevices
 */
class LanesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('lanes');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');
        $this->setEntityClass('App\Model\Entity\Lane');

        $this->addBehavior('Timestamp');

        // A lane belongs to an arena
        $this->belongsTo('Arenas', [
            'foreignKey' => 'arena_id',
            'joinType' => 'LEFT',
        ]);

        // A lane can have many matches assigned to it
        $this->hasMany('Matches', [
            'foreignKey' => 'lane_id',
        ]);

        // A lane can have many matches locked to it
        $this->hasMany('LockedMatches', [
            'className' => 'Matches',
            'foreignKey' => 'locked_by_lane_id',
        ]);

        // A lane can be assigned to many day/week schedules
        $this->hasMany('DayLanes', [
            'foreignKey' => 'lane_id',
        ]);

        // A lane can have many scoring devices
        $this->hasMany('ScoringDevices', [
            'foreignKey' => 'lane_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->integer('arena_id')
            ->requirePresence('arena_id', 'create')
            ->notEmptyString('arena_id');

        $validator
            ->integer('lane_number')
            ->requirePresence('lane_number', 'create')
            ->notEmptyString('lane_number')
            ->range('lane_number', [1, 2], 'Lane number must be 1 or 2');

        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->requirePresence('name', 'create')
            ->notEmptyString('name');

        $validator
            ->boolean('is_active')
            ->notEmptyString('is_active');

        return $validator;
    }
}
