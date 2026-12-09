<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Hiding exams and question-bank topics from students (status 0) without deleting them. */
class HiddenExamsTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function exam($name, array $over = [])
    {
        return DB::table('modeltests')->insertGetId($over + ['serial' => 1, 'exam_type' => 'Premium', 'exam_pattern' => 'Regular Exam',
                'name' => $name, 'status' => 1, 'exam_in_minutes' => 100, 'ex_time' => '80', 'solve_shet' => '']);
    }

    private function as_student($s)
    {
        return $this->withSession(['id' => $s, 'api_token' => DB::table('students')->where('id', $s)->value('api_token')]);
    }

    public function test_admin_hides_and_shows_an_exam_and_it_is_logged()
    {
        $this->actingAs($this->admin());
        $e = $this->exam('Zz Hide me');

        $this->get('/admin/all/model?q=Zz Hide')->assertOk()->assertSee('Zz Hide me')->assertSee('Hide from students');
        $this->post('/admin/visibility/model/' . $e . '?visible=0')->assertSessionHas('success');
        $this->get('/admin/all/model');   // the success message names the exam; let it pass
        $this->assertSame(0, (int) DB::table('modeltests')->where('id', $e)->value('status'));
        $this->get('/admin/all/model?q=Zz Hide')->assertDontSee('Zz Hide me');
        $this->get('/admin/all/model?show=hidden&q=Zz Hide')->assertSee('Zz Hide me')->assertSee('Show to students');
        $this->get('/admin/edit/modeltest/' . $e)->assertOk();
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'exam.hide')->where('subject_id', $e)->exists());

        $this->post('/admin/visibility/model/' . $e . '?visible=1')->assertSessionHas('success');
        $this->assertSame(1, (int) DB::table('modeltests')->where('id', $e)->value('status'));
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'exam.show')->where('subject_id', $e)->exists());
    }

    public function test_hidden_exam_leaves_the_batch_list_and_cannot_be_started_but_past_attempts_still_open()
    {
        $s = $this->student();
        $b = $this->batch(['plan' => 'Zz Exam Batch']);
        $this->enrolment($s, $b, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d H:i:s', strtotime('+30 days'))]);
        $shown = $this->exam('Zz Shown exam');
        $hidden = $this->exam('Zz Hidden exam', ['status' => 0]);
        $taken = $this->exam('Zz Taken then hidden', ['status' => 0]);
        foreach ([$shown, $hidden, $taken] as $id) {
            DB::table('modeltest_batches')->insert(['modeltest_id' => $id, 'membershipe_id' => $b]);
        }
        $answer = DB::table('modeltest_answers')->insertGetId(['student_id' => $s, 'modeltest_id' => $taken, 'action_status' => 1, 'status' => 1, 'created_at' => now()]);

        $student = $this->as_student($s);
        $student->get('/exam_by_batch/' . $b)->assertOk()->assertSee('Zz Shown exam')->assertDontSee('Zz Hidden exam');

        $this->as_student($s)->get('/spacialmodeltest-examm/' . $hidden)->assertRedirect()
            ->assertSessionHas('error', 'This exam is not available any more.');
        $this->assertFalse(DB::table('modeltest_answers')->where('modeltest_id', $hidden)->where('student_id', $s)->exists(), 'no attempt is started');

        // the student who took it before it was hidden still gets their result
        $this->as_student($s)->get('/spacialmodeltest-examm/' . $taken)->assertRedirect('seeAnswerResult/' . $answer);
    }

    public function test_hidden_question_bank_topic_is_hidden_from_students()
    {
        $this->actingAs($this->admin());
        $mk = function ($name, $status, $serial) {
            return DB::table('question_bank_groups')->insertGetId(['serial' => $serial, 'type' => 'qb', 'name' => $name, 'subject_id' => 1,
                'subject' => 'Anatomy', 'chapter_id' => 1, 'chapter' => 'Ch', 'status' => $status]);
        };
        $a = $mk('Zz Topic A', 1, -2);
        $b = $mk('Zz Topic B', 1, -1);

        $this->post('/admin/visibility/question_bank_topic/' . $a . '?visible=0')->assertSessionHas('success');
        $this->get('/admin/question_bank');   // the success message names the topic; let it pass
        $this->get('/admin/question_bank')->assertDontSee('Zz Topic A')->assertSee('Zz Topic B');
        $this->get('/admin/question_bank?show=hidden')->assertSee('Zz Topic A');

        Auth::logout();
        $s = $this->student();
        $this->as_student($s)->get('/question_bank')->assertRedirect('/question_bank_topic/' . $b);
        $this->as_student($s)->get('/question_bank_topic/' . $a)->assertRedirect('/question_bank')
            ->assertSessionHas('error', 'This topic is not available any more.');
    }
}
