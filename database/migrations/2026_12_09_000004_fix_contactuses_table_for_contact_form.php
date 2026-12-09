<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fixes the contactuses table for the contact form (Admin → CMS → Messages):
 * - `id` had lost AUTO_INCREMENT (every new row got id 0, so the second message failed);
 * - `message` held only 255 characters; it becomes TEXT.
 * Raw SQL, so doctrine/dbal is not needed.
 */
class FixContactusesTableForContactForm extends Migration
{
    public function up()
    {
        if (Schema::hasTable('contactuses')) {
            DB::statement('ALTER TABLE `contactuses` MODIFY `id` INT UNSIGNED NOT NULL AUTO_INCREMENT');
            DB::statement('ALTER TABLE `contactuses` MODIFY `message` TEXT NOT NULL');
        }
    }

    public function down()
    {
        // AUTO_INCREMENT on `id` is kept: removing it would break the form again.
        if (Schema::hasTable('contactuses')) {
            // Longer messages are cut to 255 characters so the column can be narrowed again.
            DB::statement('UPDATE `contactuses` SET `message` = LEFT(`message`, 255)');
            DB::statement('ALTER TABLE `contactuses` MODIFY `message` VARCHAR(255) NOT NULL');
        }
    }
}
