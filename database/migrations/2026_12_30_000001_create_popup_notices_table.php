<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Homepage popup notices (Admin → Website content → Popup notice). The newest switched-on one
 * whose dates include today is shown on the homepage, up to times_per_day times a day per visitor.
 */
class CreatePopupNoticesTable extends Migration
{
    public function up()
    {
        Schema::create('popup_notices', function (Blueprint $t) {
            $t->increments('id');
            $t->string('title', 150);
            $t->text('body')->nullable();               // rich text (App\Support\RichText::clean)
            $t->string('image', 120)->nullable();       // file name in public/uploads/popup
            $t->string('button_text', 60)->nullable();
            $t->string('button_link', 500)->nullable();
            $t->unsignedTinyInteger('times_per_day')->default(3);
            $t->string('audience', 10)->default('all'); // all, guest (not logged in), student (logged in)
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->boolean('is_active')->default(1);
            $t->unsignedInteger('created_by')->nullable();
            $t->unsignedInteger('updated_by')->nullable();
            $t->timestamps();
            $t->index(['is_active', 'starts_on', 'ends_on']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('popup_notices');
    }
}
