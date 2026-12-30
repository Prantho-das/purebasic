<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Practice exams (App\Support\PracticeExams): timed, marked per question type with negative marks,
 * by subject / chapter, retaken as often as a student likes. Questions use the exam question format
 * (MCQ: each option true or false; SBA: one best answer).
 */
class CreatePracticeExamsTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('practice_exams')) {
            Schema::create('practice_exams', function (Blueprint $t) {
                $t->increments('id');
                $t->string('title', 200);
                $t->text('description')->nullable();
                $t->unsignedInteger('subject_id')->nullable();     // categories.id
                $t->unsignedInteger('chapter_id')->nullable();     // chapters.id
                $t->unsignedSmallInteger('duration_minutes')->default(30);
                $t->decimal('sba_mark', 6, 2)->default(1);         // a correct SBA
                $t->decimal('sba_negative', 6, 2)->default(0.25);  // a wrong SBA
                $t->decimal('mcq_mark', 6, 2)->default(0.2);       // each MCQ option judged right
                $t->decimal('mcq_negative', 6, 2)->default(0.05);  // each MCQ option judged wrong
                $t->unsignedTinyInteger('pass_percent')->nullable();
                $t->string('access', 10)->default('all');          // all logged-in students / chosen batches
                $t->boolean('shuffle')->default(false);
                $t->boolean('show_answers')->default(true);
                $t->boolean('is_active')->default(false);
                $t->integer('serial')->default(0);
                $t->unsignedInteger('created_by')->nullable();
                $t->unsignedInteger('updated_by')->nullable();
                $t->timestamps();
                $t->index(['subject_id', 'chapter_id']);
            });
        }
        if (!Schema::hasTable('practice_exam_batches')) {
            Schema::create('practice_exam_batches', function (Blueprint $t) {
                $t->unsignedInteger('practice_exam_id');
                $t->unsignedInteger('batch_id');                   // memberships.id
                $t->primary(['practice_exam_id', 'batch_id']);
            });
        }
        if (!Schema::hasTable('practice_questions')) {
            Schema::create('practice_questions', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('practice_exam_id')->index();
                $t->integer('serial')->default(0);
                $t->longText('question');
                $t->text('detailss')->nullable();                  // explanation (same name as exam questions)
                $t->string('solve_link', 255)->nullable();
                $t->tinyInteger('is_multi')->default(0);           // 1 MCQ, 0 SBA
                $t->string('copied_from', 40)->nullable();         // e.g. questions:123, qb:45
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('practice_options')) {
            Schema::create('practice_options', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('question_id')->index();
                $t->unsignedInteger('practice_exam_id')->index();
                $t->string('option', 1000);
                $t->tinyInteger('correct_or_not')->default(0);
                $t->timestamps();
            });
        }
        if (!Schema::hasTable('practice_attempts')) {
            Schema::create('practice_attempts', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('practice_exam_id');
                $t->unsignedInteger('student_id');
                $t->string('status', 12)->default('running');      // running / submitted
                $t->dateTime('started_at');
                $t->dateTime('deadline_at');
                $t->dateTime('submitted_at')->nullable();
                $t->text('question_order');                        // JSON question ids, as shown
                $t->mediumText('answers')->nullable();             // JSON, see PracticeExams::cleanAnswers
                $t->decimal('score', 8, 2)->nullable();
                $t->decimal('total_marks', 8, 2)->nullable();
                $t->decimal('percentage', 5, 1)->nullable();
                $t->boolean('passed')->nullable();
                $t->unsignedSmallInteger('sba_right')->default(0);
                $t->unsignedSmallInteger('sba_wrong')->default(0);
                $t->unsignedSmallInteger('mcq_right')->default(0);  // MCQ options judged right
                $t->unsignedSmallInteger('mcq_wrong')->default(0);
                $t->unsignedSmallInteger('unanswered')->default(0); // questions left blank
                $t->boolean('timed_out')->default(false);
                $t->timestamps();
                $t->index(['practice_exam_id', 'student_id']);
                $t->index(['student_id', 'status']);
            });
        }
    }

    public function down()
    {
        foreach (['practice_attempts', 'practice_options', 'practice_questions', 'practice_exam_batches', 'practice_exams'] as $t) {
            Schema::dropIfExists($t);
        }
    }
}
