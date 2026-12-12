<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Links a settlement (a discount) to the renewal-history payment it was given on.
 * Additive only: one nullable column; no existing row changes.
 */
class AddHistoryIdToEnrolmentSettlements extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('enrolment_settlements') || Schema::hasColumn('enrolment_settlements', 'history_id')) {
            return;
        }
        Schema::table('enrolment_settlements', function (Blueprint $table) {
            $table->unsignedInteger('history_id')->nullable()->index()->after('bulk_id');
        });
    }

    public function down()
    {
        if (Schema::hasTable('enrolment_settlements') && Schema::hasColumn('enrolment_settlements', 'history_id')) {
            Schema::table('enrolment_settlements', function (Blueprint $table) {
                $table->dropIndex(['history_id']);
                $table->dropColumn('history_id');
            });
        }
    }
}
