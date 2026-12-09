<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive: secondary indexes for lookups that currently scan whole tables
 * (see docs/admin-audit/DATABASE-AUDIT.md section 3). No data is changed.
 * Each index is created only if its table and columns exist and no index of that name
 * exists yet; down drops only these indexes. On MySQL 8 the build is online, but the
 * modeltest_answer_details index (~1.8M rows) takes a while: run it off-peak.
 */
class AddLookupIndexes extends Migration
{
    const INDEXES = [
        ['students', 'pb_students_mobile_idx', ['mobile']],
        ['students', 'pb_students_email_idx', ['email']],
        ['batch_students', 'pb_batch_students_student_batch_idx', ['student_id', 'batch_id']],
        ['paidmembers', 'pb_paidmembers_student_batch_idx', ['student_id', 'batch_id']],
        ['paidmembers', 'pb_paidmembers_approve_idx', ['is_approve']],
        ['batchpackages', 'pb_batchpackages_batch_idx', ['batch_id']],
        ['batch_subscription_history', 'pb_bsh_batch_created_idx', ['batch_id', 'created_at']],
        ['batch_subscription_history', 'pb_bsh_student_idx', ['student_id']],
        ['modeltest_answer_details', 'pb_mad_answer_idx', ['modeltest_answer_id']],
        ['watch_count', 'pb_watch_count_user_lecture_idx', ['user_id', 'lecture_id']],
        ['options', 'pb_options_question_idx', ['question_id']],
        ['questions', 'pb_questions_modeltest_idx', ['modeltest_id']],
        ['modeltest_answers', 'pb_modeltest_answers_student_test_idx', ['student_id', 'modeltest_id']],
        ['attent_modeltests', 'pb_attent_student_test_idx', ['student_id', 'modeltest_id']],
        ['lecture_sheets', 'pb_lecture_sheets_cp_idx', ['cp_id']],
        ['chapters', 'pb_chapters_cat_idx', ['cat_id']],
    ];

    public function up()
    {
        foreach (self::INDEXES as list($table, $name, $columns)) {
            if (!Schema::hasTable($table) || !Schema::hasColumns($table, $columns) || $this->exists($table, $name)) {
                continue;
            }
            $cols = implode(', ', array_map(function ($c) { return '`' . $c . '`'; }, $columns));
            DB::statement("ALTER TABLE `{$table}` ADD INDEX `{$name}` ({$cols})");
        }
    }

    public function down()
    {
        foreach (self::INDEXES as list($table, $name)) {
            if (Schema::hasTable($table) && $this->exists($table, $name)) {
                DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$name}`");
            }
        }
    }

    private function exists($table, $name)
    {
        return count(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$name])) > 0;
    }
}
