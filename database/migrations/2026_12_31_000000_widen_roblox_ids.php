<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // ROBLOX ids and dates after 2038 do not fit in an INT.
    private const COLUMNS = [
        'fingerprints' => ['user_id' => 'NOT NULL'],
        'game_data' => ['user_id' => 'NOT NULL'],
        'data_rollback_points' => ['user_id' => 'NOT NULL'],
        'groups' => ['group_id' => 'NOT NULL'],
        'punishments' => ['expires' => 'DEFAULT NULL'],
    ];

    public function up(): void
    {
        $this->setType('BIGINT');
    }

    public function down(): void
    {
        $this->setType('INT');
    }

    private function setType(string $type): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column => $modifier) {
                DB::statement("ALTER TABLE `$table` MODIFY `$column` $type $modifier");
            }
        }
    }
};
