<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mentor designation is now edited with the rich-text editor, whose HTML can be longer than 255
 * characters. Widens varchar(255) to TEXT: every existing value fits unchanged.
 */
class WidenMentorDesignation extends Migration
{
    public function up()
    {
        if (Schema::hasColumn('mentors', 'designation')) {
            DB::statement('ALTER TABLE mentors MODIFY designation TEXT NOT NULL');
        }
    }

    public function down()
    {
        // Not narrowed back: values longer than 255 characters would be cut.
    }
}
