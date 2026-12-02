<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class ChangeShowOnlyFirstWaitlistChildDefault extends BaseMigration
{
    /**
     * Change Method.
     *
     * @return void
     */
    public function change(): void
    {
        $table = $this->table('schedules');
        $table->changeColumn('show_only_first_waitlist_child', 'boolean', [
            'default' => true,
            'null' => false,
        ]);
        $table->update();
    }
}
