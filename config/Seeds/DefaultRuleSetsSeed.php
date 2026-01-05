<?php

declare(strict_types=1);

use Migrations\BaseSeed;

/**
 * DefaultRuleSetsSeed seed.
 *
 * Matches RulesetsFixture.php for consistency between production and test data.
 */
class DefaultRuleSetsSeed extends BaseSeed
{
    /**
     * Run Method.
     *
     * Write your database seeder using this method.
     *
     * More information on writing seeds is available here:
     * https://book.cakephp.org/migrations/4/en/seeding.html
     *
     * @return void
     */
    public function run(): void
    {
        $data = [
            [
                'name' => 'Standard Rules',
                'description' => 'Standard axe throwing rules (6-4-2 scoring)',
                'bullseye_points' => 6,
                'middle_ring_points' => 4,
                'outer_ring_points' => 2,
                'clutch_inner_points' => 7,
                'clutch_outer_points' => 7,
                'allows_line_scoring' => false,
                'black_red_line_points' => 0,
                'red_blue_line_points' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Urban Rules',
                'description' => 'Urban rules with line scoring (5-3-1 scoring)',
                'bullseye_points' => 5,
                'middle_ring_points' => 3,
                'outer_ring_points' => 1,
                'clutch_inner_points' => 7,
                'clutch_outer_points' => 5,
                'allows_line_scoring' => true,
                'black_red_line_points' => 4,
                'red_blue_line_points' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Premier Rules',
                'description' => 'Premier rules with enhanced clutch (5-3-1 scoring)',
                'bullseye_points' => 5,
                'middle_ring_points' => 3,
                'outer_ring_points' => 1,
                'clutch_inner_points' => 7,
                'clutch_outer_points' => 5,
                'allows_line_scoring' => false,
                'black_red_line_points' => 0,
                'red_blue_line_points' => 0,
                'is_active' => true,
            ],
            [
                'name' => 'Alternate Rules',
                'description' => 'Alternate rules (inactive)',
                'bullseye_points' => 5,
                'middle_ring_points' => 3,
                'outer_ring_points' => 1,
                'clutch_inner_points' => 7,
                'clutch_outer_points' => 5,
                'allows_line_scoring' => false,
                'black_red_line_points' => 0,
                'red_blue_line_points' => 0,
                'is_active' => false,
            ],
        ];

        $table = $this->table('rulesets');
        $table->insert($data)->save();
    }
}
