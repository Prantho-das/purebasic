<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin → Payments → Payment checks: what an admin decided about a suspicious payment group
 * ("looks fine", or "removed a duplicate copy" with the paid amount taken off). New table only;
 * no existing table or row is touched.
 */
class CreatePaymentReviewsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('payment_reviews')) {
            return;
        }
        Schema::create('payment_reviews', function (Blueprint $table) {
            $table->increments('id');
            $table->string('kind', 20);                         // twice | shared | other | unlinked | overpaid
            $table->string('ref', 120);                         // trx:<id> | pay:<id> | enr:<id>
            $table->string('action', 20);                       // ok | removed
            $table->text('note')->nullable();
            $table->unsignedInteger('payment_id')->nullable();  // the copy that was removed
            $table->unsignedInteger('enrolment_id')->nullable();
            $table->decimal('paid_adjust', 12, 2)->nullable();  // taken off batch_students.paid
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unsignedInteger('undone_by')->nullable();
            $table->timestamp('undone_at')->nullable();
            $table->index(['kind', 'ref']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('payment_reviews');
    }
}
