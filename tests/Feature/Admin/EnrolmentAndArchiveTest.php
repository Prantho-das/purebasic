<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnrolmentAndArchiveTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_enrolment_status_changes_are_saved_and_logged()
    {
        $e = $this->enrolment($this->student(), $this->batch());

        $this->post('/admin/enroll/approve/' . $e)->assertRedirect('/admin/batch_student')->assertSessionHas('success');
        $this->assertSame(1, (int) $this->row('batch_students', $e)->enroll_status);
        $this->assertSame(990001, (int) $this->row('batch_students', $e)->updated_by);

        $this->post('/admin/enroll/deactivate/' . $e);
        $this->assertSame(2, (int) $this->row('batch_students', $e)->enroll_status);
        $this->assertSame(2, DB::table('admin_activity_log')->where('subject_type', 'batch_students')->where('subject_id', $e)->count());

        $this->post('/admin/enroll/approve/999999999')->assertSessionHas('error');
    }

    public function test_manual_subscription_needs_days_with_a_payment()
    {
        $s = $this->student(); $b = $this->batch();
        $e = $this->enrolment($s, $b, ['paid' => 100]);

        $this->post("/admin/updateSubscription/user/$s/batch/$b", ['paid' => 500])->assertSessionHasErrors('addition');
        $this->assertEquals(100, $this->row('batch_students', $e)->paid);
    }

    public function test_manual_subscription_updates_only_the_latest_row_and_records_the_admin()
    {
        $s = $this->student(); $b = $this->batch();
        $old = $this->enrolment($s, $b, ['paid' => 1]);
        $new = $this->enrolment($s, $b, ['paid' => 2]);

        $this->post("/admin/updateSubscription/user/$s/batch/$b", ['paid' => 900, 'fees' => 900, 'addition' => 60, 'reference' => 'Cash-01'])
            ->assertRedirect("/admin/payment/user/$s");

        $this->assertEquals(1, $this->row('batch_students', $old)->paid);
        $latest = $this->row('batch_students', $new);
        $this->assertEquals(900, $latest->paid);
        $this->assertSame(1, (int) $latest->enroll_status);
        $this->assertSame(990001, (int) $latest->updated_by);
        $this->assertSame('Cash-01', $latest->reference);
        $this->assertSame(date('Y-m-d', strtotime('+60 day')), substr($latest->subscription_end, 0, 10));

        $history = DB::table('batch_subscription_history')->where('student_id', $s)->get();
        $this->assertCount(1, $history);
        $this->assertSame('Cash-01', $history[0]->reference_id);
        $this->assertSame(990001, (int) $history[0]->created_by);
    }

    public function test_deleting_a_student_archives_them_and_keeps_their_payments()
    {
        $s = $this->student(); $b = $this->batch();
        $p = $this->payment($s, $b);

        $this->post('/admin/student-delete/' . $s)->assertSessionHas('success');

        $student = $this->row('students', $s);
        $this->assertSame('0', (string) $student->status);
        $this->assertNull($student->api_token);
        $this->assertNotNull($this->row('paidmembers', $p));
    }

    public function test_deleting_a_batch_archives_it_and_keeps_its_enrolments()
    {
        $s = $this->student(); $b = $this->batch();
        $e = $this->enrolment($s, $b);

        $this->post('/admin/addmition/batch/delete/' . $b)->assertRedirect('/admin/addmition/batch');

        $this->assertSame(0, (int) $this->row('memberships', $b)->status);
        $this->assertNotNull($this->row('batch_students', $e));
    }

    public function test_repaired_pages()
    {
        $e = $this->enrolment($this->student(), $this->batch());
        $this->get('/admin/batch_student/' . $e . '/edit')->assertOk()->assertSee('Edit enrolment');

        $qid = DB::table('questions')->insertGetId(['question' => 'Fixture question', 'modeltest_id' => 1]);
        DB::table('options')->insert(['question_id' => $qid, 'modeltest_id' => 1, 'option' => 'Option A', 'correct_or_not' => 1]);
        $this->get('/admin/all/option/' . $qid)->assertRedirect('/admin/edit/questions/' . $qid);   // the option pages are now part of the question form
    }

    public function test_not_found_student_no_longer_logs_the_admin_out()
    {
        $this->get('/admin/payment/user/999999999')->assertNotFound();
        $this->get('/admin')->assertStatus(200);
    }
    public function test_manual_renewal_adds_days_after_a_running_subscription()
    {
        $s = $this->student(); $b = $this->batch();
        $end = date('Y-m-d H:i:s', strtotime('+10 day'));
        $e = $this->enrolment($s, $b, ['enroll_status' => 1, 'subscription_start' => '2026-01-01 00:00:00', 'subscription_end' => $end]);

        $this->post("/admin/updateSubscription/user/$s/batch/$b", ['paid' => 900, 'addition' => 30])->assertRedirect("/admin/payment/user/$s");
        $row = $this->row('batch_students', $e);
        $this->assertSame(date('Y-m-d', strtotime($end . ' +30 day')), substr($row->subscription_end, 0, 10));   // 10 + 30 days
        $this->assertSame('2026-01-01 00:00:00', $row->subscription_start);
        $h = DB::table('batch_subscription_history')->where('student_id', $s)->first();
        $this->assertSame(substr($end, 0, 10), substr($h->subscription_start, 0, 10));   // the period paid for

        // "Count from today" sets (or shortens) the end from today
        $this->post("/admin/updateSubscription/user/$s/batch/$b", ['addition' => 5, 'from' => 'today']);
        $this->assertSame(date('Y-m-d', strtotime('+5 day')), substr($this->row('batch_students', $e)->subscription_end, 0, 10));

        $this->post("/admin/updateSubscription/user/$s/batch/$b", ['addition' => 5, 'from' => 'yesterday'])->assertSessionHasErrors('from');
    }
}
