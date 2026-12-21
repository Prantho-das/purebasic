<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Students are in Bangladesh unless they say otherwise: new rows default to it and empty ones are filled in. */
class DefaultStudentCountryBangladesh extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE students MODIFY country VARCHAR(255) NULL DEFAULT 'Bangladesh'");
        DB::table('students')->where(function ($q) {
            $q->whereNull('country')->orWhere('country', '');
        })->update(['country' => 'Bangladesh']);
    }

    /** Only the column default is undone: which rows were empty before is not known any more. */
    public function down()
    {
        DB::statement('ALTER TABLE students MODIFY country VARCHAR(255) NULL DEFAULT NULL');
    }
}
