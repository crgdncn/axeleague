<?php

declare(strict_types=1);

use Migrations\BaseMigration;

class MakeWeekNumberNullable extends BaseMigration
{
    /**
     * Up Method.
     *
     * @return void
     */
    public function up(): void
    {
        $table = $this->table('weeks');
        $table->changeColumn('week_number', 'integer', [
            'null' => true,
            'default' => null,
        ])
            ->update();
    }

    /**
     * Down Method.
     *
     * @return void
     */
    public function down(): void
    {
        $table = $this->table('weeks');
        $table->changeColumn('week_number', 'integer', [
            'null' => false,
        ])
            ->update();
    }
}
