<?php

namespace Tests\Feature\Admin;

use App\Services\Admin\AdminActionException;
use App\Services\Admin\PaymentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentApprovalTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_approving_a_first_payment_enrols_and_starts_a_subscription()
    {
        $s = $this->student(); $b = $this->batch();
        $e = $this->enrolment($s, $b);
        $p = $this->payment($s, $b, ['amount' => 500]);

        $this->post('/admin/payment/approval/' . $p)->assertRedirect('/admin/payment');

        $enrolment = $this->row('batch_students', $e);
        $this->assertSame(1, (int) $enrolment->enroll_status);
        $this->assertEquals(500, $enrolment->paid);
        $this->assertNotNull($enrolment->subscription_end);
        $this->assertSame(date('Y-m-d', strtotime('+30 day')), substr($enrolment->subscription_end, 0, 10));
        $this->assertSame(1, (int) $this->row('paidmembers', $p)->is_approve);
        $this->assertSame(1, DB::table('batch_subscription_history')->where('student_id', $s)->count());
        $this->assertSame(1, DB::table('admin_activity_log')->where('action', 'payment.approve')->where('subject_id', $p)->count());
    }

    /** Regression: the old check always said "no subscription" and restarted the period. */
    public function test_a_second_instalment_keeps_the_running_subscription_dates()
    {
        $s = $this->student(); $b = $this->batch();
        $start = date('Y-m-d H:i:s', strtotime('-10 day'));
        $end = date('Y-m-d H:i:s', strtotime('+20 day'));
        $e = $this->enrolment($s, $b, ['enroll_status' => 1, 'paid' => 1000, 'subscription_start' => $start, 'subscription_end' => $end]);
        $p = $this->payment($s, $b, ['amount' => 500]);

        (new PaymentService)->approve($p);

        $enrolment = $this->row('batch_students', $e);
        $this->assertEquals(1500, $enrolment->paid);
        $this->assertSame($start, $enrolment->subscription_start);
        $this->assertSame($end, $enrolment->subscription_end);
        $this->assertSame(0, DB::table('batch_subscription_history')->where('student_id', $s)->count());
    }

    public function test_a_payment_cannot_be_approved_twice()
    {
        $s = $this->student(); $b = $this->batch();
        $e = $this->enrolment($s, $b);
        $p = $this->payment($s, $b, ['amount' => 500]);

        (new PaymentService)->approve($p);
        $this->post('/admin/payment/approval/' . $p)->assertSessionHas('error');

        $this->assertEquals(500, $this->row('batch_students', $e)->paid);
    }

    public function test_the_latest_of_duplicate_enrolment_rows_receives_the_payment()
    {
        $s = $this->student(); $b = $this->batch();
        $old = $this->enrolment($s, $b, ['enroll_status' => 2]);
        $new = $this->enrolment($s, $b);
        $p = $this->payment($s, $b);

        (new PaymentService)->approve($p);

        $this->assertSame(2, (int) $this->row('batch_students', $old)->enroll_status);
        $this->assertSame(1, (int) $this->row('batch_students', $new)->enroll_status);
    }

    public function test_payment_without_enrolment_is_refused_and_nothing_changes()
    {
        $s = $this->student(); $b = $this->batch();
        $p = $this->payment($s, $b);

        try {
            (new PaymentService)->approve($p);
            $this->fail('Expected refusal');
        } catch (AdminActionException $e) {
            $this->assertContains('no enrolment', $e->getMessage());
        }
        $this->assertSame(0, (int) $this->row('paidmembers', $p)->is_approve);
    }

    public function test_reject_pending_but_not_approved_payments()
    {
        $s = $this->student(); $b = $this->batch(); $this->enrolment($s, $b);
        $pending = $this->payment($s, $b);
        $approved = $this->payment($s, $b, ['is_approve' => 1]);

        $this->post('/admin/payment/reject/' . $pending)->assertSessionHas('success');
        $this->post('/admin/payment/reject/' . $approved)->assertSessionHas('error');

        $this->assertSame(2, (int) $this->row('paidmembers', $pending)->is_approve);
        $this->assertSame(1, (int) $this->row('paidmembers', $approved)->is_approve);
    }

    public function test_old_paid_member_screen_now_enrols_too()
    {
        $s = $this->student(); $b = $this->batch();
        $e = $this->enrolment($s, $b);
        $p = $this->payment($s, $b, ['amount' => 700]);

        $this->post('/admin/paid/member/approve/' . $p);

        $this->assertSame(1, (int) $this->row('batch_students', $e)->enroll_status);
        $this->assertEquals(700, $this->row('batch_students', $e)->paid);
    }

    public function test_deleting_a_paid_member_archives_the_payment_and_keeps_the_student()
    {
        $s = $this->student(); $b = $this->batch();
        $p = $this->payment($s, $b);

        $this->post('/admin/paid/member/delete/' . $p);

        $this->assertSame(2, (int) $this->row('paidmembers', $p)->status);
        $this->assertNotNull($this->row('students', $s));
    }
}
