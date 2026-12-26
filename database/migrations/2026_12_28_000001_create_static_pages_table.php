<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Static pages: HTML an admin pastes in Admin → Website content → Static pages, published at /{slug}.
 * layout: full (the HTML is the whole page, served as it is) or site (shown inside the site's menu and footer).
 */
class CreateStaticPagesTable extends Migration
{
    public function up()
    {
        Schema::create('static_pages', function (Blueprint $t) {
            $t->increments('id');
            $t->string('title', 150);
            $t->string('slug', 100)->unique();
            $t->longText('html')->nullable();
            $t->string('layout', 10)->default('full');
            $t->string('meta_description', 300)->nullable();
            $t->boolean('status')->default(0);   // 0 draft, 1 published
            $t->unsignedInteger('created_by')->nullable();
            $t->unsignedInteger('updated_by')->nullable();
            $t->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('static_pages');
    }
}
