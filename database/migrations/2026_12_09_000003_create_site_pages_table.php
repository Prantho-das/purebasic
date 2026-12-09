<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Editable content for website pages such as About us (Admin → CMS → Pages).
 * One row per page; "content" holds the page's sections as JSON. Fields that were never saved
 * fall back to the defaults in config/site_pages.php.
 */
class CreateSitePagesTable extends Migration
{
    public function up()
    {
        Schema::create('site_pages', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug', 100)->unique();
            $table->longText('content')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('site_pages');
    }
}
