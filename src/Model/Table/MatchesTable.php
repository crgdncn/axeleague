<?php

declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Game;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class MatchesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('matches');
        $this->setEntityClass(Game::class);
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

        $this->belongsTo('Player1', [
            'className' => 'Users',
            'foreignKey' => 'player1_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Player2', [
            'className' => 'Users',
            'foreignKey' => 'player2_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Lanes', [
            'foreignKey' => 'lane_id',
        ]);

        $this->belongsTo('LockedByLane', [
            'className' => 'Lanes',
            'foreignKey' => 'locked_by_lane_id',
        ]);

        $this->belongsTo('Winner', [
            'className' => 'Users',
            'foreignKey' => 'winner_id',
        ]);

        $this->belongsTo('TournamentBracket', [
            'className' => 'TournamentBrackets',
            'foreignKey' => 'tournament_bracket_id',
        ]);

        $this->hasMany('Rounds', [
            'foreignKey' => 'match_id',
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
            ->integer('player1_id')
            ->requirePresence('player1_id', 'create')
            ->notEmptyString('player1_id');

        $validator
            ->integer('player2_id')
            ->requirePresence('player2_id', 'create')
            ->notEmptyString('player2_id');

        $validator
            ->integer('match_order')
            ->requirePresence('match_order', 'create')
            ->notEmptyString('match_order');

        $validator
            ->scalar('status')
            ->notEmptyString('status');

        return $validator;
    }
}
