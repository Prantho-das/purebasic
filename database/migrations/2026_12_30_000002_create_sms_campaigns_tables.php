<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bulk SMS (Admin → Students → Bulk SMS): one campaign per send, one recipient row per number, so a
 * send can run in small steps, be continued after a break, and show who got it and who didn't.
 */
class CreateSmsCampaignsTables extends Migration
{
    public function up()
    {
        Schema::create('sms_campaigns', function (Blueprint $t) {
            $t->increments('id');
            $t->text('message');
            $t->text('audience')->nullable();          // JSON: batches, who, numbers (for the record)
            $t->unsignedInteger('total')->default(0);
            $t->unsignedInteger('sent')->default(0);
            $t->unsignedInteger('failed')->default(0);
            $t->string('status', 12)->default('sending');   // sending, done, stopped
            $t->unsignedInteger('created_by')->nullable();
            $t->timestamps();
        });
        Schema::create('sms_campaign_recipients', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('campaign_id');
            $t->unsignedInteger('student_id')->nullable();
            $t->string('mobile', 20);
            $t->string('status', 10)->default('pending');   // pending, sent, failed
            $t->string('error', 255)->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->index(['campaign_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('sms_campaign_recipients');
        Schema::dropIfExists('sms_campaigns');
    }
}
