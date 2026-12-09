<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The admin dashboard (and other screens) count enrolments per batch with
 * "WHERE batch_id = ? AND enroll_status = 1". Without an index every such
 * query scans the whole batch_students table.
 */
class AddBatchEnrollIndexToBatchStudentsTable extends Migration
{
    const INDEX = 'batch_students_batch_id_enroll_status_index';

    public function up()
    {
        if ($this->indexExists()) {
            return;
        }
        Schema::table('batch_students', function (Blueprint $table) {
            $table->index(['batch_id', 'enroll_status'], self::INDEX);
        });
    }

    public function down()
    {
        if (!$this->indexExists()) {
            return;
        }
        Schema::table('batch_students', function (Blueprint $table) {
            $table->dropIndex(self::INDEX);
        });
    }

    private function indexExists()
    {
        return count(DB::select('SHOW INDEX FROM batch_students WHERE Key_name = ?', [self::INDEX])) > 0;
    }
}
