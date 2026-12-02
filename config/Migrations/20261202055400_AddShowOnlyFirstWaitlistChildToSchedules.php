<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddShowOnlyFirstWaitlistChildToSchedules extends BaseMigration
{
    /**
     * Change Method.
     *
     * @return void
     */
    public function change(): void
    {
        $table = $this->table('schedules');
        $table->addColumn('show_only_first_waitlist_child', 'boolean', [
            'default' => false,
            'null' => false,
        ]);
        $table->update();
    }
}
