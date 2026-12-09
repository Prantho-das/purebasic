<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * help.details was varchar(500); FAQ answers are now rich text and can be longer.
 * Widening to TEXT keeps every existing value as it is. The rollback narrows it back only if no
 * value is longer than 500 characters, so it can never cut a stored answer.
 */
class WidenHelpDetails extends Migration
{
    public function up()
    {
        if (Schema::hasTable('help') && DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE `help` MODIFY `details` TEXT NOT NULL');
        }
    }

    public function down()
    {
        if (!Schema::hasTable('help') || DB::getDriverName() !== 'mysql') {
            return;
        }
        $longest = (int) DB::table('help')->selectRaw('max(char_length(details)) as n')->value('n');
        if ($longest > 500) {
            throw new RuntimeException('help.details holds ' . $longest . ' characters; not narrowing it to 500.');
        }
        DB::statement('ALTER TABLE `help` MODIFY `details` VARCHAR(500) NOT NULL');
    }
}
