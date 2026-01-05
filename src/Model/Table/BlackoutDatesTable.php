<?php

declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * BlackoutDates Model
 *
 * Table for managing blackout dates (holidays, tournaments, closures)
 * that prevent league weeks from being scheduled.
 *
 * @method \App\Model\Entity\BlackoutDate newEmptyEntity()
 * @method \App\Model\Entity\BlackoutDate newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\BlackoutDate> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\BlackoutDate get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\BlackoutDate findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\BlackoutDate patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\BlackoutDate> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\BlackoutDate|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\BlackoutDate saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\BlackoutDate>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\BlackoutDate>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\BlackoutDate>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\BlackoutDate> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\BlackoutDate>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\BlackoutDate>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\BlackoutDate>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\BlackoutDate> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class BlackoutDatesTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('blackout_dates');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->requirePresence('name', 'create')
            ->notEmptyString('name', 'Blackout date name is required');

        $validator
            ->scalar('description')
            ->maxLength('description', 16777215) // TEXT type
            ->allowEmptyString('description');

        $validator
            ->date('start_date')
            ->requirePresence('start_date', 'create')
            ->notEmptyDate('start_date', 'Start date is required');

        $validator
            ->date('end_date')
            ->requirePresence('end_date', 'create')
            ->notEmptyDate('end_date', 'End date is required')
            ->add('end_date', 'validRange', [
                'rule' => function ($value, $context) {
                    if (!isset($context['data']['start_date'])) {
                        return true;
                    }

                    return $value >= $context['data']['start_date'];
                },
                'message' => 'End date must be on or after the start date',
            ]);

        $validator
            ->boolean('is_active')
            ->notEmptyString('is_active');

        return $validator;
    }
}
