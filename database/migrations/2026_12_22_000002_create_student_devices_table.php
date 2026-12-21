<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One device per student: the devices (browsers) a student signed in from or tried to.
 * status: allowed (the one device the student may use), other (known, not allowed), blocked (by an admin).
 */
class CreateStudentDevicesTable extends Migration
{
    public function up()
    {
        Schema::create('student_devices', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('student_id')->index();
            $t->string('device_key', 64);
            $t->string('label', 120)->nullable();      // e.g. "Chrome on Android"
            $t->string('user_agent', 500)->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('status', 10)->default('other');
            $t->timestamp('first_seen_at')->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamp('last_refused_at')->nullable();
            $t->unsignedInteger('changed_by')->nullable();   // admin who last blocked/allowed it
            $t->timestamps();
            $t->unique(['student_id', 'device_key']);
            $t->index(['status', 'last_refused_at']);
        });

        if (!DB::table('business_settings')->where('type', 'student_one_device')->exists()) {
            DB::table('business_settings')->insert(['type' => 'student_one_device', 'value' => '1', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down()
    {
        Schema::dropIfExists('student_devices');
        DB::table('business_settings')->where('type', 'student_one_device')->delete();
    }
}
