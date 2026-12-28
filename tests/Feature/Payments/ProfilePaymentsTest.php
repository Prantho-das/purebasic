<?php

namespace Tests\Feature\Payments;

use App\Support\StudentPayments;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

/** Payment history tab of the student profile. */
class ProfilePaymentsTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function as($id)
    {
        return $this->withSession(['id' => $id, 'api_token' => DB::table('students')->where('id', $id)->value('api_token')]);
    }

    private function history($student, $batch, array $over)
    {
        return DB::table('batch_subscription_history')->insertGetId($over + ['student_id' => $student, 'batch_id' => $batch, 'status' => 1, 'created_at' => now()]);
    }

    public function test_each_payment_shows_once_with_its_state()
    {
        $me = $this->student();
        $a = $this->batch(['plan' => 'Zz Cawson Batch']);
        $b = $this->batch(['plan' => 'Zz Workshop']);

        $this->payment($me, $a, ['amount' => 3000, 'mar' => 'bkash personal', 'transaction' => 'TXA1', 'is_approve' => 1, 'created_at' => '2026-01-05 10:00:00']);
        $this->payment($me, $b, ['amount' => 500, 'mar' => 'Nagad', 'transaction' => 'TXB2', 'is_approve' => 0, 'created_at' => '2026-03-01 10:00:00']);
        $this->payment($me, $b, ['amount' => 200, 'mar' => 'rocket', 'transaction' => 'TXC3', 'is_approve' => 2, 'created_at' => '2026-02-01 10:00:00']);
        $this->payment($me, $a, ['amount' => 0, 'mar' => 'offline', 'transaction' => 'office', 'is_approve' => 1]);   // access, not money
        $this->history($me, $a, ['paid' => 1500, 'reference_id' => 'BKX9', 'created_by' => $me, 'created_at' => '2026-04-01 10:00:00',
            'subscription_start' => '2026-04-01 10:00:00', 'subscription_end' => '2026-10-01 10:00:00']);
        $this->history($me, $a, ['paid' => 800, 'reference_id' => 'Cash-01', 'created_by' => 990001, 'created_at' => '2026-05-01 10:00:00']);
        $this->history($me, $a, ['paid' => null, 'reference_id' => 'from approval']);   // made by approving TXA1: not shown again

        $p = StudentPayments::for($me);
        $this->assertSame(['Cash-01', 'BKX9', 'TXB2', 'TXC3', 'TXA1'], array_column($p['rows'], 'reference'));   // newest first
        $this->assertSame(['paid', 'paid', 'pending', 'rejected', 'paid'], array_column($p['rows'], 'state'));
        $this->assertSame(['Paid at office', 'bKash', 'Nagad', 'Rocket', 'bKash personal'], array_column($p['rows'], 'method'));
        $this->assertEquals(5300, $p['total']);   // 3000 + 1500 + 800
        $this->assertSame(1, $p['pending']);

        $this->as($me)->get('/student/profile/' . $me)->assertOk()
            ->assertSee('data-tab="payments"', false)->assertSee('Payment History')
            ->assertSee('Zz Cawson Batch')->assertSee('৳5,300')->assertSee('Awaiting approval')->assertSee('TXB2');
    }

    public function test_no_payments_and_old_page_redirect()
    {
        $me = $this->student();
        $this->as($me)->get('/student/profile/' . $me)->assertOk()->assertSee('No payments yet');

        $this->as($me)->withSession(['_flash' => ['new' => [], 'old' => ['error']], 'error' => 'bKash cancelled'])
            ->get('/payment_history/' . $me)->assertRedirect('/student/profile/' . $me . '#payments')->assertSessionHas('error', 'bKash cancelled');
        $other = $this->student(['mobile' => '01700000099']);
        $this->as($me)->get('/payment_history/' . $other)->assertRedirect('/home');
    }

    public function test_overview_shows_exam_performance_and_the_lecture_chart()
    {
        $me = $this->student();
        $html = $this->as($me)->get('/student/profile/' . $me)->assertOk()->getContent();
        $start = strpos($html, 'id="panel-overview"');
        $end = strpos($html, '{{-- /panel-overview --}}') ?: strpos($html, 'id="panel-personal"');
        $overview = substr($html, $start, $end - $start);
        $this->assertContains('Exam Performance', $overview);
        $this->assertContains('Exams Taken', $overview);
        $this->assertNotContains('Exam Performance', substr($html, strpos($html, 'id="panel-analytics"'), 20000));
        $this->assertContains('initCharts();', $html);   // drawn on load, not only when Analytics opens
    }
}
