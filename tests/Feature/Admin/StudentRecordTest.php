<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The student record tabs (subscriptions, course access, exams) and the live login codes on the student list. */
class StudentRecordTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    private function activeEnrolment($s, $plan)
    {
        $b = $this->batch(['plan' => $plan]);
        $this->enrolment($s, $b, ['enroll_status' => 1, 'payable' => 5000, 'paid' => 5000,
            'subscription_start' => date('Y-m-d H:i:s', strtotime('-10 days')), 'subscription_end' => date('Y-m-d H:i:s', strtotime('+20 days'))]);
        return $b;
    }

    public function test_old_view_as_student_urls_open_admin_pages()
    {
        $s = $this->student(['name' => 'Zz Record Person']);
        $this->get('/admin/profile/user/' . $s)->assertRedirect(route('admin.student', $s));
        foreach (['payment', 'lecture', 'live_class', 'discussion', 'exam', 'modeltest'] as $page) {
            $this->get('/admin/' . $page . '/user/' . $s)->assertOk()->assertSee('Zz Record Person')
                ->assertSee('Course access')->assertDontSee('Join Our Newsletter');
        }
        $this->get('/admin/payment/user/999999999')->assertNotFound();
    }

    public function test_subscriptions_show_history_and_the_form_updates_the_enrolment()
    {
        $s = $this->student();
        $b = $this->activeEnrolment($s, 'Zz Sub Batch');
        $this->get('/admin/payment/user/' . $s)->assertOk()->assertSee('Zz Sub Batch')->assertSee('Record a payment or set the end date');

        $this->post('/admin/updateSubscription/user/' . $s . '/batch/' . $b, ['addition' => 30, 'paid' => 4000, 'fees' => 4000, 'reference' => 'Zz-REF'])
            ->assertRedirect('/admin/payment/user/' . $s);
        $this->get('/admin/payment/user/' . $s)->assertSee('Zz-REF')->assertSee('4,000');
    }

    public function test_course_access_lists_card_links()
    {
        $s = $this->student();
        $b = $this->activeEnrolment($s, 'Zz Access Batch');
        DB::table('batchpackages')->insert(['batch_id' => $b, 'title' => 'Zz Card', 'fild_5' => 'https://example.test/schedule',
            'fild_9' => 'https://zoom.example.test/j/1', 'fild_6' => '', 'created_at' => now(), 'updated_at' => now()]);

        $this->get('/admin/live_class/user/' . $s)->assertOk()->assertSee('Zz Card')
            ->assertSee('example.test/schedule')->assertSee('zoom.example.test/j/1')->assertSee('Not set');
    }

    public function test_exams_list_results()
    {
        $s = $this->student();
        $exam = DB::table('modeltests')->insertGetId(['name' => 'Zz Mock Exam', 'exam_in_minutes' => 100, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('modeltest_answers')->insert(['student_id' => $s, 'modeltest_id' => $exam, 'exam_pattern' => 'Regular exam', 'point' => 72.5,
            'percentage' => 72.5, 'right_answers' => 80, 'wrong_answers' => 15, 'unanswered_questions' => 5, 'status' => 1, 'created_at' => now()]);

        $this->get('/admin/exam/user/' . $s)->assertOk()->assertSee('Zz Mock Exam')->assertSee('72.5')->assertSee('80 · 15 · 5');
    }

    public function test_login_codes_show_on_the_list_and_update_live()
    {
        $s = $this->student(['name' => 'Zz Code Person', 'otp' => 4821, 'updated_at' => now()]);
        $other = $this->student(['name' => 'Zz No Code']);

        $this->get('/admin/student_info?q=Zz Code')->assertOk()->assertSee('Login code')->assertSee('4821');

        $res = $this->getJson('/admin/student_info/otps?ids=' . $s . ',' . $other)->assertOk();
        $this->assertSame('4821', $res->json('codes.' . $s));
        $this->assertNull($res->json('codes.' . $other));
        $this->assertContains('no-store', $res->headers->get('Cache-Control'));
        $this->assertContains($s, array_column($res->json('recent'), 'id'));

        // used codes are cleared, and old codes drop out of the "waiting" strip
        DB::table('students')->where('id', $s)->update(['otp' => null]);
        $this->assertNull($this->getJson('/admin/student_info/otps?ids=' . $s)->json('codes.' . $s));
        DB::table('students')->where('id', $other)->update(['otp' => 1111, 'updated_at' => now()->subHour()]);
        $this->assertNotContains($other, array_column($this->getJson('/admin/student_info/otps')->json('recent'), 'id'));
    }

    public function test_login_codes_need_the_students_permission()
    {
        \Illuminate\Support\Facades\Auth::logout();
        $this->get('/admin/student_info/otps')->assertRedirect();
    }
}
