<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExamScreensTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    private function exam($name, array $over = [])
    {
        return DB::table('modeltests')->insertGetId($over + ['serial' => 1, 'exam_type' => 'Premium', 'exam_pattern' => 'Regular Exam',
                'name' => $name, 'status' => 1, 'exam_in_minutes' => 100, 'ex_time' => '80', 'solve_shet' => '']);
    }

    private function attempt($examId, $studentId, $point, $at = '2026-03-01 10:00:00')
    {
        return DB::table('modeltest_answers')->insertGetId(['student_id' => $studentId, 'modeltest_id' => $examId, 'point' => $point,
            'right_answers' => 10, 'wrong_answers' => 2, 'unanswered_questions' => 3, 'status' => 1, 'created_at' => $at]);
    }

    public function test_exam_list_filters_and_counts()
    {
        $batch = $this->batch();
        $a = $this->exam('Zz exam alpha');
        $b = $this->exam('Zz exam beta', ['exam_type' => 'Free']);
        DB::table('modeltest_batches')->insert(['modeltest_id' => $a, 'membershipe_id' => $batch]);
        DB::table('questions')->insert(['modeltest_id' => $a, 'question' => 'Q?', 'status' => 1]);
        $this->attempt($a, $this->student(), 50);

        $ids = function ($url) {
            return $this->get($url)->assertOk()->viewData('model')->pluck('id')->map('intval')->sort()->values()->all();
        };
        $this->assertSame([$a, $b], $ids('/admin/all/model?q=' . urlencode('Zz exam')));
        $this->assertSame([$a], $ids('/admin/all/model?batch=' . $batch));
        $this->assertSame([$b], $ids('/admin/all/model?q=Zz&type=Free'));
        $this->assertSame([$a], $ids('/admin/all/model?q=' . $a));

        $row = $this->get('/admin/all/model?q=' . $a)->viewData('model')->first();
        $this->assertSame(1, (int) $row->questions);
        $this->assertSame(1, (int) $row->attempts);
    }

    public function test_exam_with_attempts_cannot_be_deleted()
    {
        $a = $this->exam('Zz taken');
        $this->attempt($a, $this->student(), 40);
        $this->post('/admin/delete/modeltest/' . $a)->assertSessionHas('error');
        $this->assertNotNull($this->row('modeltests', $a));

        $b = $this->exam('Zz attended only');
        DB::table('attent_modeltests')->insert(['student_id' => $this->student(), 'modeltest_id' => $b]);
        $this->post('/admin/delete/modeltest/' . $b)->assertSessionHas('error');
        $this->assertNotNull($this->row('modeltests', $b));
    }

    public function test_untaken_exam_can_be_deleted_and_is_logged()
    {
        $a = $this->exam('Zz never taken');
        $this->post('/admin/delete/modeltest/' . $a)->assertSessionHas('success');
        $this->assertNull($this->row('modeltests', $a));
        $log = DB::table('admin_activity_log')->where('action', 'exam.delete')->where('subject_id', $a)->first();
        $this->assertNotNull($log);
        $this->assertContains('Zz never taken', $log->before);
    }

    public function test_results_list_filters_by_student_exam_and_date()
    {
        $e1 = $this->exam('Zz results one');
        $e2 = $this->exam('Zz results two');
        $s1 = $this->student(['name' => 'Zz Result Taker']);
        $s2 = $this->student(['name' => 'Someone Else']);
        $r1 = $this->attempt($e1, $s1, 70, '2026-03-01 10:00:00');
        $r2 = $this->attempt($e2, $s1, 60, '2026-04-01 10:00:00');
        $r3 = $this->attempt($e1, $s2, 80, '2026-03-05 10:00:00');

        $ids = function ($url) {
            return $this->get($url)->assertOk()->viewData('results')->pluck('id')->map('intval')->sort()->values()->all();
        };
        $this->assertSame([$r1, $r2], $ids('/admin/student/result?q=' . urlencode('Zz Result Taker')));
        $this->assertSame([$r1, $r3], $ids('/admin/student/result?exam=' . $e1));
        $this->assertSame([$r2], $ids('/admin/student/result?q=' . urlencode('Zz Result Taker') . '&from=2026-03-15&to=2026-04-30'));
    }

    public function test_exam_results_rank_highest_first_with_summary()
    {
        $e = $this->exam('Zz ranked');
        $low = $this->attempt($e, $this->student(), 20);
        $high = $this->attempt($e, $this->student(), 90);
        $res = $this->get('/admin/exam-wise-result/' . $e)->assertOk();
        $this->assertSame([$high, $low], $res->viewData('rows')->pluck('id')->map('intval')->all());
        $this->assertSame(2, (int) $res->viewData('summary')->n);
        $this->assertSame(55.0, round((float) $res->viewData('summary')->avg_point, 1));
        $this->get('/admin/exam-wise-result/999999999')->assertNotFound();
    }

    public function test_question_bank_topic_with_questions_cannot_be_deleted()
    {
        $t = DB::table('question_bank_groups')->insertGetId(['serial' => 1, 'type' => 'qb', 'name' => 'Zz topic', 'subject_id' => 1,
            'subject' => 'Anatomy', 'chapter_id' => 1, 'chapter' => 'Ch', 'status' => 1]);
        DB::table('question_bank_questions')->insert(['question_bank_id' => $t, 'question' => 'Q?']);
        $this->get('/admin/question_bank')->assertOk();
        $this->post('/admin/delete/question_bank_topic/' . $t)->assertSessionHas('error');
        $this->assertNotNull($this->row('question_bank_groups', $t));

        DB::table('question_bank_questions')->where('question_bank_id', $t)->delete(); // test row only
        $this->post('/admin/delete/question_bank_topic/' . $t)->assertSessionHas('success');
        $this->assertNull($this->row('question_bank_groups', $t));
        $this->get('/admin/question_bank_questions/999999999')->assertNotFound();
    }
}
