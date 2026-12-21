<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Every confirmation message sent (or tried) for an enrolment: shows who got it and when. */
class CreateEnrolmentNoticesTable extends Migration
{
    public function up()
    {
        Schema::create('enrolment_notices', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('enrolment_id')->index();
            $t->unsignedInteger('student_id');
            $t->unsignedInteger('batch_id')->index();
            $t->string('channel', 10);          // sms | email
            $t->boolean('ok');
            $t->string('error', 255)->nullable();
            $t->unsignedInteger('sent_by')->nullable();   // admin; null = automatic (bKash)
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('enrolment_notices');
    }
}
