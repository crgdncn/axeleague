<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

class TournamentBracketsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('tournament_brackets');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Tournaments', [
            'foreignKey' => 'tournament_id',
            'joinType' => 'INNER',
        ]);

        $this->belongsTo('Matches', [
            'foreignKey' => 'match_id',
            'joinType' => 'LEFT',
        ]);

        $this->belongsTo('Participant1', [
            'className' => 'TournamentParticipants',
            'foreignKey' => 'participant1_id',
            'joinType' => 'LEFT',
        ]);

        $this->belongsTo('Participant2', [
            'className' => 'TournamentParticipants',
            'foreignKey' => 'participant2_id',
            'joinType' => 'LEFT',
        ]);

        $this->belongsTo('WinningParticipant', [
            'className' => 'TournamentParticipants',
            'foreignKey' => 'winner_id',
            'joinType' => 'LEFT',
        ]);

        $this->belongsTo('LosingParticipant', [
            'className' => 'TournamentParticipants',
            'foreignKey' => 'loser_id',
            'joinType' => 'LEFT',
        ]);

        $this->belongsTo('FeedsToBracket', [
            'className' => 'TournamentBrackets',
            'foreignKey' => 'feeds_to_bracket_id',
            'joinType' => 'LEFT',
        ]);

        $this->belongsTo('LoserFeedsToBracket', [
            'className' => 'TournamentBrackets',
            'foreignKey' => 'loser_feeds_to_bracket_id',
            'joinType' => 'LEFT',
        ]);

        $this->hasMany('ChildBrackets', [
            'className' => 'TournamentBrackets',
            'foreignKey' => 'feeds_to_bracket_id',
        ]);

        $this->hasMany('LoserChildBrackets', [
            'className' => 'TournamentBrackets',
            'foreignKey' => 'loser_feeds_to_bracket_id',
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->integer('id')
            ->allowEmptyString('id', null, 'create');

        $validator
            ->integer('tournament_id')
            ->requirePresence('tournament_id', 'create')
            ->notEmptyString('tournament_id');

        $validator
            ->scalar('bracket_type')
            ->requirePresence('bracket_type', 'create')
            ->notEmptyString('bracket_type')
            ->inList('bracket_type', ['winners', 'losers']);

        $validator
            ->integer('round_number')
            ->requirePresence('round_number', 'create')
            ->notEmptyString('round_number')
            ->greaterThanOrEqual('round_number', 1);

        $validator
            ->integer('match_number')
            ->requirePresence('match_number', 'create')
            ->notEmptyString('match_number')
            ->greaterThanOrEqual('match_number', 1);

        $validator
            ->integer('match_id')
            ->allowEmptyString('match_id');

        $validator
            ->integer('participant1_id')
            ->allowEmptyString('participant1_id');

        $validator
            ->integer('participant2_id')
            ->allowEmptyString('participant2_id');

        $validator
            ->integer('winner_id')
            ->allowEmptyString('winner_id');

        $validator
            ->integer('loser_id')
            ->allowEmptyString('loser_id');

        $validator
            ->boolean('is_bye')
            ->notEmptyString('is_bye');

        $validator
            ->integer('feeds_to_bracket_id')
            ->allowEmptyString('feeds_to_bracket_id');

        $validator
            ->integer('loser_feeds_to_bracket_id')
            ->allowEmptyString('loser_feeds_to_bracket_id');

        $validator
            ->boolean('is_complete')
            ->notEmptyString('is_complete');

        return $validator;
    }
}
