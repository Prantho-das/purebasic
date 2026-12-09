<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * batchpackages.batch_category holds a batch_categories id but was TINYINT (max 127). With MySQL
 * strict mode off, a course card saved with category id 128 or higher was silently stored as 127.
 * Widening to INT keeps every existing value as it is. The rollback narrows it back only if every
 * value still fits, so it can never change a stored category.
 */
class WidenBatchpackagesBatchCategory extends Migration
{
    public function up()
    {
        if (Schema::hasTable('batchpackages') && DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `batchpackages` MODIFY `batch_category` INT NOT NULL DEFAULT '2'");
        }
    }

    public function down()
    {
        if (!Schema::hasTable('batchpackages') || DB::getDriverName() !== 'mysql') {
            return;
        }
        $max = (int) DB::table('batchpackages')->max('batch_category');
        if ($max > 127) {
            throw new RuntimeException('batchpackages.batch_category holds ' . $max . '; not narrowing it to TINYINT.');
        }
        DB::statement("ALTER TABLE `batchpackages` MODIFY `batch_category` TINYINT NOT NULL DEFAULT '2'");
    }
}
