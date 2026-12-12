<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mentors get a display order set in Admin → Mentors. Additive: a nullable column, no row is changed.
 * Mentors without a number keep today's order (newest edit first), after the numbered ones.
 */
class AddSerialToMentors extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('mentors', 'serial')) {
            Schema::table('mentors', function (Blueprint $table) {
                $table->unsignedInteger('serial')->nullable()->after('designation')->index();
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('mentors', 'serial')) {
            Schema::table('mentors', function (Blueprint $table) {
                $table->dropIndex(['serial']);
                $table->dropColumn('serial');
            });
        }
    }
}
