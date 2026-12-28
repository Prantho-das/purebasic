<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who sees a menu item: all (everyone), guest (only visitors who aren't logged in, e.g. "Login")
 * or student (only logged-in students). Existing items keep showing to everyone.
 */
class AddVisibilityToMenus extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('menus', 'visibility')) {
            Schema::table('menus', function (Blueprint $t) {
                $t->string('visibility', 10)->default('all')->after('is_active');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('menus', 'visibility')) {
            Schema::table('menus', function (Blueprint $t) {
                $t->dropColumn('visibility');
            });
        }
    }
}
