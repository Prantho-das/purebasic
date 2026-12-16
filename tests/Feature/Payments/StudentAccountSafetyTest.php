<?php

namespace Tests\Feature\Payments;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

class StudentAccountSafetyTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function signedIn($studentId)
    {
        $token = DB::table('students')->where('id', $studentId)->value('api_token');
        return $this->withSession(['id' => $studentId, 'api_token' => $token]);
    }

    public function test_a_student_cannot_edit_someone_elses_profile()
    {
        $me = $this->student(['name' => 'Me', 'email' => 'me@example.test', 'mobile' => '0171111111']);
        $other = $this->student(['name' => 'Other', 'email' => 'other@example.test', 'mobile' => '0172222222']);

        $this->signedIn($me)->post('/student/profile/update', ['id' => $other, 'name' => 'Hacked'])->assertSessionHas('error');

        $this->assertSame('Other', DB::table('students')->where('id', $other)->value('name'));
    }

    public function test_a_student_edits_their_own_profile()
    {
        $me = $this->student(['name' => 'Me', 'email' => 'me@example.test', 'mobile' => '0171111111']);

        $this->signedIn($me)->post('/student/profile/update', ['id' => $me, 'name' => 'New name', 'email' => 'me@example.test', 'mobile' => '0171111111'])
            ->assertRedirect('/student/profile/' . $me);

        $this->assertSame('New name', DB::table('students')->where('id', $me)->value('name'));
    }

    public function test_saving_the_profile_keeps_the_students_batch()
    {
        $me = $this->student(['email' => 'me@example.test', 'mobile' => '0171111111', 'batch_id' => 7]);

        $this->signedIn($me)->post('/student/profile/update', ['name' => 'New name', 'email' => 'me@example.test', 'mobile' => '0171111111']);

        $this->assertEquals(7, DB::table('students')->where('id', $me)->value('batch_id'));
    }

    public function test_the_old_dashboard_address_opens_the_profile()
    {
        $me = $this->student(['email' => 'me@example.test', 'mobile' => '0171111111']);

        $this->signedIn($me)->get('/student/dashboard/' . $me)->assertRedirect('/student/profile/' . $me);
        $this->signedIn($me)->get('/student/dashboard/999999')->assertRedirect('/student/profile/' . $me);
    }

    public function test_a_student_cannot_open_someone_elses_exam_answers()
    {
        $me = $this->student(['email' => 'me@example.test', 'mobile' => '0171111111']);
        $other = $this->student(['email' => 'other@example.test', 'mobile' => '0172222222']);
        $answer = DB::table('modeltest_answers')->insertGetId(['student_id' => $other, 'modeltest_id' => 1, 'action_status' => 1, 'created_at' => now()]);

        $this->signedIn($me)->get('/seeAnswerResult/' . $answer)->assertNotFound();
    }

    public function test_exam_history_lists_only_results_of_the_signed_in_student()
    {
        $me = $this->student(['email' => 'me@example.test', 'mobile' => '0171111111']);
        $exam = DB::table('modeltests')->insertGetId(['name' => 'Anatomy Mock', 'exam_pattern' => 'Regular Exam', 'exam_in_minutes' => 60, 'solve_shet' => 'null', 'status' => 1]);
        $opened = DB::table('modeltests')->insertGetId(['name' => 'Opened Only', 'exam_pattern' => 'Regular exam', 'exam_in_minutes' => 100, 'solve_shet' => 'null', 'status' => 1]);
        DB::table('modeltest_answers')->insert([
            ['student_id' => $me, 'modeltest_id' => $exam, 'action_status' => 1, 'total_questions' => 30, 'point' => 28.4, 'point_1' => 10.25, 'created_at' => now()],
            ['student_id' => $me, 'modeltest_id' => $opened, 'action_status' => 0, 'total_questions' => 0, 'point' => 0, 'point_1' => null, 'created_at' => now()],
        ]);

        $this->signedIn($me)->get('/my_exam_history/999999')->assertRedirect('/my_exam_history/' . $me);
        $this->signedIn($me)->get('/my_exam_history/' . $me)
            ->assertOk()
            ->assertSee('Anatomy Mock')
            ->assertSee('47.3%')                      // 28.4 of 60 marks
            ->assertSee('/exam/point/list/fcps/' . $exam) // "Regular Exam" gets the regular merit lists
            ->assertDontSee('Opened Only');
    }

    public function test_my_courses_groups_active_pending_and_expired_courses()
    {
        $me = $this->student(['email' => 'me@example.test', 'mobile' => '0171111111']);
        $running = $this->batch(['plan' => 'Running Batch']);
        $waiting = $this->batch(['plan' => 'Waiting Batch']);
        $ended = $this->batch(['plan' => 'Ended Batch']);
        $this->enrolment($me, $running, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d', strtotime('+10 days'))]);
        $this->enrolment($me, $waiting, ['enroll_status' => 0, 'fees' => 2500, 'payable' => 2500]);
        $this->enrolment($me, $ended, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d', strtotime('-5 days'))]);
        // The same batch enrolled twice shows once, as the row that gives access
        $this->enrolment($me, $running, ['enroll_status' => 0]);

        $html = $this->signedIn($me)->get('/student/profile/' . $me)->assertOk()->getContent();
        $panel = function ($name) use ($html) {
            preg_match('/data-mc-panel="' . $name . '".*?(?=data-mc-panel=|<style>)/s', $html, $m);
            return $m[0] ?? '';
        };

        $this->assertStringContainsString('Running Batch', $panel('active'));
        $this->assertStringContainsString('10 days left', $panel('active'));
        $this->assertStringNotContainsString('Running Batch', $panel('pending'));
        $this->assertStringContainsString('Waiting Batch', $panel('pending'));
        $this->assertStringContainsString('/payment/' . $waiting, $panel('pending'));
        $this->assertStringContainsString('Ended Batch', $panel('expired'));
        $this->assertStringContainsString('Access ended on', $panel('expired'));
    }

    public function test_the_profile_has_an_exam_history_tab()
    {
        $me = $this->student(['email' => 'me@example.test', 'mobile' => '0171111111']);
        $exam = DB::table('modeltests')->insertGetId(['name' => 'Renal Exam', 'exam_pattern' => 'Lecture', 'exam_in_minutes' => 20, 'solve_shet' => 'null', 'status' => 1]);
        $answer = DB::table('modeltest_answers')->insertGetId(['student_id' => $me, 'modeltest_id' => $exam, 'action_status' => 1, 'total_questions' => 10, 'point' => 15.2, 'created_at' => now()]);

        $this->signedIn($me)->get('/student/profile/' . $me)
            ->assertOk()
            ->assertSee('data-tab="exams"', false)
            ->assertSee('Renal Exam')
            ->assertSee('76%')                                  // 15.2 of 20 marks
            ->assertSee('/seeAnswerResult/' . $answer)
            ->assertSee('/exam/point/list/' . $exam);
    }

    public function test_a_login_name_used_by_another_account_is_refused()
    {
        $me = $this->student(['email' => 'me@example.test', 'mobile' => '0171111111']);
        $this->student(['email' => 'taken@example.test', 'mobile' => '0173333333']);

        $this->signedIn($me)->post('/student/profile/update', ['mobile' => '0173333333', 'email' => 'me@example.test'])->assertSessionHasErrors('mobile');
        $this->assertSame('0171111111', DB::table('students')->where('id', $me)->value('mobile'));
    }

    public function test_a_php_file_cannot_be_uploaded_as_a_profile_photo()
    {
        $me = $this->student(['email' => 'me@example.test', 'mobile' => '0171111111']);
        $path = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, '<?php echo "x";');
        $file = new \Illuminate\Http\UploadedFile($path, 'shell.php', null, null, true);

        $this->signedIn($me)->post('/student/profile/update', ['photo' => $file])->assertSessionHasErrors('photo');
        $this->assertEmpty(glob(public_path('uploads/user/*.php')));
    }

    public function test_an_archived_student_cannot_log_in_but_an_active_one_can()
    {
        $active = $this->student(['email' => 'active@example.test', 'password' => md5('secret1')]);
        $this->student(['email' => 'gone@example.test', 'password' => md5('secret1'), 'status' => '0']);

        \Illuminate\Support\Facades\Mail::fake();
        $this->post('/student/login', ['email' => 'active@example.test', 'password' => 'secret1'])
            ->assertRedirect('/student/otp/' . $active . '/login');
        $this->post('/student/login', ['email' => 'gone@example.test', 'password' => 'secret1'])
            ->assertSessionHas('error', 'We could not find an account with that mobile number or email.');
    }
}
