<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Exam options may now carry bold / italic / underline tags (<b>…</b>), which count against the column:
 * room for 255 visible characters plus their formatting. Only widens the column; no row changes.
 */
class WidenExamOptions extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE options MODIFY `option` VARCHAR(1000) NOT NULL');
    }

    /** Back to 255: refused while an option is longer, so nothing is cut. */
    public function down()
    {
        if (DB::table('options')->whereRaw('CHAR_LENGTH(`option`) > 255')->exists()) {
            throw new RuntimeException('Some options are longer than 255 characters; shorten them before rolling back.');
        }
        DB::statement('ALTER TABLE options MODIFY `option` VARCHAR(255) NOT NULL');
    }
}
