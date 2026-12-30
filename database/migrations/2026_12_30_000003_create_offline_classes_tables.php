<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Offline classes: dated classes at a venue for students of chosen courses, with a seat limit,
 * and the students' bookings (App\Support\OfflineClasses).
 */
class CreateOfflineClassesTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('offline_classes')) {
            Schema::create('offline_classes', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('batch_id');            // memberships.id: the course whose students may book
                $t->string('title', 150)->nullable();
                $t->date('class_date');
                $t->time('start_time');
                $t->time('end_time')->nullable();
                $t->string('venue', 150);
                $t->string('address', 500);
                $t->string('map_link', 500)->nullable();
                $t->unsignedSmallInteger('seats')->default(30);
                $t->text('note')->nullable();
                $t->boolean('is_open')->default(true);       // closed: no new bookings, existing ones stay
                $t->unsignedInteger('created_by')->nullable();
                $t->unsignedInteger('updated_by')->nullable();
                $t->timestamps();
                $t->index(['batch_id', 'class_date']);
            });
        }
        if (!Schema::hasTable('offline_bookings')) {
            Schema::create('offline_bookings', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('class_id');
                $t->unsignedInteger('student_id');
                $t->unsignedInteger('batch_id');
                $t->string('token', 40)->unique();           // the pass link sent by SMS
                $t->string('status', 12)->default('booked'); // booked / cancelled
                $t->string('sms_status', 12)->nullable();    // sent / failed / null (no valid number)
                $t->string('sms_error', 255)->nullable();
                $t->timestamp('cancelled_at')->nullable();
                $t->string('cancelled_by', 12)->nullable();  // student / admin
                $t->timestamps();
                $t->unique(['class_id', 'student_id']);       // a new booking after a cancel reuses the row
                $t->index(['student_id', 'status']);
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('offline_bookings');
        Schema::dropIfExists('offline_classes');
    }
}
