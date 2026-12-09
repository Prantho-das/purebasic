<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manual settlement of old dues on enrolments ("paid" outside the system, or "waived").
 * Additive only: creates one new table and touches no existing table or row.
 * Each row keeps the enrolment's payable/paid before and after, so a settlement can be undone.
 */
class CreateEnrolmentSettlementsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('enrolment_settlements')) {
            return;
        }
        Schema::create('enrolment_settlements', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('batch_student_id')->index();
            $table->unsignedInteger('student_id')->index();
            $table->unsignedInteger('batch_id')->nullable();
            $table->string('kind', 10);                 // paid | waived
            $table->string('bulk_id', 36)->nullable()->index();   // set when made by a bulk settlement
            $table->decimal('amount', 12, 2);
            $table->date('received_on')->nullable();    // when the money came in (paid only)
            $table->string('reference', 255)->nullable();
            $table->text('note')->nullable();
            $table->double('payable_before')->nullable();
            $table->double('paid_before')->nullable();
            $table->double('payable_after')->nullable();
            $table->double('paid_after')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('undone_at')->nullable();
            $table->unsignedInteger('undone_by')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('enrolment_settlements');
    }
}
