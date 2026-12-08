<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class AddShuffleSeedToSchedules extends BaseMigration
{
    /**
     * Change Method.
     *
     * @return void
     */
    public function change(): void
    {
        $table = $this->table('schedules');
        $table->addColumn('shuffle_seed', 'integer', [
            'default' => null,
            'null' => true,
        ]);
        $table->update();
    }
}
