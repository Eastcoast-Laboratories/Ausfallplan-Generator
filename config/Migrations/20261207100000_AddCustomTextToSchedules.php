<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddCustomTextToSchedules extends BaseMigration
{
    /**
     * Change Method.
     *
     * @return void
     */
    public function change(): void
    {
        $table = $this->table('schedules');
        $table->addColumn('custom_text', 'text', [
            'default' => null,
            'null' => true,
        ]);
        $table->update();
    }
}
