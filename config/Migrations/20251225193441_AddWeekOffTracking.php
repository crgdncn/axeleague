<?php

declare(strict_types=1);

use Migrations\BaseMigration;

class AddWeekOffTracking extends BaseMigration
{
    /**
     * Migrate up - add week off tracking columns
     */
    public function up(): void
    {
        $table = $this->table('weeks');

        if ($table->hasColumn('is_week_off') || $table->hasColumn('week_off_reason')) {
            return;
        }

        $table
            ->addColumn('is_week_off', 'boolean', [
                'default' => false,
                'null' => false,
                'after' => 'is_completed',
            ])
            ->addColumn('week_off_reason', 'string', [
                'limit' => 255,
                'null' => true,
                'after' => 'is_week_off',
            ])
            ->addIndex(['is_week_off'])
            ->update();
    }

    /**
     * Migrate down - remove week off tracking columns
     */
    public function down(): void
    {
        if (!$this->hasTable('blackout_dates')) {
            return;
        }

        $table = $this->table('weeks');

        if ($table->hasIndex('week_off_reason')) {
            $table->removeIndexByName('weeks_is_week_off');
        }

        if ($table->hasColumn('week_off_reason')) {
            $table ->removeColumn('week_off_reason');
        }

        if ($table->hasColumn('is_week_off')) {
            $table->removeColumn('is_week_off');
        }

        $table->update();
    }
}
