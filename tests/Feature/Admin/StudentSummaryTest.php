<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Student summary: quiz, exam and video marks per student of one batch. */
class StudentSummaryTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function exam()
    {
        return DB::table('modeltests')->insertGetId(['serial' => 0, 'exam_pattern' => 'Regular exam', 'exam_type' => 'Premium', 'name' => 'Zz Sum',
            'status' => 1, 'exam_in_minutes' => 50, 'ex_time' => '30', 'solve_shet' => 'null']);
    }

    private function answer($student, $exam, $point)
    {
        DB::table('modeltest_answers')->insert(['student_id' => $student, 'modeltest_id' => $exam, 'point' => $point, 'created_at' => now()]);
    }

    public function test_marks_per_student()
    {
        $this->actingAs($this->admin());
        $batch = $this->batch(['plan' => 'Zz Summary Batch']);
        $a = $this->student(['name' => 'Zz Alpha']);
        $b = $this->student(['name' => 'Zz Beta']);
        $quiz = $this->exam();
        $exam = $this->exam();
        DB::table('modeltest_batches')->insert(['modeltest_id' => $quiz, 'membershipe_id' => $batch, 'lecture_id' => 5]);
        DB::table('modeltest_batches')->insert(['modeltest_id' => $exam, 'membershipe_id' => $batch, 'lecture_id' => null]);
        $this->answer($a, $quiz, 4);
        $this->answer($a, $exam, 10.5);
        $this->answer($b, $exam, 30);
        DB::table('watch_count')->insert([
            ['lecture_id' => '1', 'user_id' => (string) $a, 'batch_id' => (string) $batch, 'count' => 2],
            ['lecture_id' => '2', 'user_id' => (string) $a, 'batch_id' => (string) $batch, 'count' => 1],
            ['lecture_id' => '2', 'user_id' => (string) $a, 'batch_id' => (string) $batch, 'count' => 1],   // duplicate row: counted once
        ]);

        $this->get('/admin/report/summary')->assertOk()->assertSee('Choose a batch');
        $rows = $this->get('/admin/report/summary?batch=' . $batch)->assertOk()->assertSee('Zz Alpha')->viewData('rows');
        $this->assertSame([$b, $a], $rows->pluck('id')->map(function ($v) { return (int) $v; })->all());   // highest total first
        $alpha = $rows->firstWhere('id', $a);
        $this->assertEquals([4, 10.5, 4, 18.5], [$alpha->quiz, $alpha->exam, $alpha->video, $alpha->total]);   // 2 lectures opened × 2
        $this->assertSame(4, \App\Support\VideoMarks::forStudent($a, $batch));   // what the student sees
        $this->assertSame(0, \App\Support\VideoMarks::forStudent($b, $batch));

        $this->post('/admin/report/summary/data', ['batch_id' => $batch])->assertRedirect('/admin/report/summary?batch=' . $batch);
    }
}
