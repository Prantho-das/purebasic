<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Books only stored an uploaded photo: the `name` column holds the image filename,
 * so the homepage showed titles like "lc_image_1.jpeg". This adds a real title.
 */
class AddTitleToBooksTable extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('books', 'title')) {
            Schema::table('books', function (Blueprint $table) {
                $table->string('title')->nullable()->after('id');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('books', 'title')) {
            Schema::table('books', function (Blueprint $table) {
                $table->dropColumn('title');
            });
        }
    }
}
