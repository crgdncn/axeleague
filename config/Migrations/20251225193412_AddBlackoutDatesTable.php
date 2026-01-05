<?php

declare(strict_types=1);

use Migrations\BaseMigration;

class AddBlackoutDatesTable extends BaseMigration
{
    /**
     * Migrate up - create blackout_dates table
     */
    public function up(): void
    {
        $table = $this->table('blackout_dates');
        $table
            ->addColumn('name', 'string', [
                'limit' => 255,
                'null' => false,
            ])
            ->addColumn('description', 'text', [
                'null' => true,
            ])
            ->addColumn('start_date', 'date', [
                'null' => false,
            ])
            ->addColumn('end_date', 'date', [
                'null' => false,
            ])
            ->addColumn('is_active', 'boolean', [
                'default' => true,
                'null' => false,
            ])
            ->addColumn('created', 'timestamp', [
                'default' => 'CURRENT_TIMESTAMP',
                'null' => false,
            ])
            ->addColumn('modified', 'timestamp', [
                'default' => 'CURRENT_TIMESTAMP',
                'null' => false,
            ])
            ->addIndex(['start_date'])
            ->addIndex(['end_date'])
            ->addIndex(['is_active'])
            ->addIndex(['start_date', 'end_date', 'is_active'], ['name' => 'idx_blackout_range_active'])
            ->create();

        // Add trigger for modified timestamp
        $this->execute("DROP TRIGGER IF EXISTS update_blackout_dates_modtime ON blackout_dates");
        $this->execute("
            CREATE TRIGGER update_blackout_dates_modtime
            BEFORE UPDATE ON blackout_dates
            FOR EACH ROW
            EXECUTE FUNCTION update_modified_column()
        ");
    }

    /**
     * Migrate down - drop blackout_dates table
     */
    public function down(): void
    {
        if ($this->hasTable('blackout_dates')) {
            $this->table('blackout_dates')->drop()->save();
        }

    }
}
