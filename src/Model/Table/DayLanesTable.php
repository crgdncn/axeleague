<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * DayLanes Model
 *
 * Tracks which lanes are available for which days of the week in a league.
 *
 * @property \App\Model\Table\LeaguesTable&\Cake\ORM\Association\BelongsTo $Leagues
 * @property \App\Model\Table\WeeksTable&\Cake\ORM\Association\BelongsTo $Weeks
 * @property \App\Model\Table\LanesTable&\Cake\ORM\Association\BelongsTo $Lanes
 */
class DayLanesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('day_lanes');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Leagues', [
            'foreignKey' => 'league_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Weeks', [
            'foreignKey' => 'week_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Lanes', [
            'foreignKey' => 'lane_id',
            'joinType' => 'INNER',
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
            ->integer('week_id')
            ->requirePresence('week_id', 'create')
            ->notEmptyString('week_id');

        $validator
            ->integer('lane_id')
            ->requirePresence('lane_id', 'create')
            ->notEmptyString('lane_id');

        return $validator;
    }
}
