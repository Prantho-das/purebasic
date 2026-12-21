<?php

namespace Tests\Feature\Payments;

use App\Http\Controllers\BkashController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

/** bKash is replaced by a fake that returns what the real gateway would send back. */
class BkashPaymentTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $studentId;
    private $batchId;
    private $durationId;

    protected function setUp()
    {
        parent::setUp();
        $this->studentId = $this->student();
        $this->batchId = $this->batch();
        $this->durationId = DB::table('batch_duration')->insertGetId([
            'bd_batch_id' => (string) $this->batchId, 'bd_duration' => 180, 'bd_fee' => 3000,
        ]);
    }

    private function fakeGateway(array $completed)
    {
        $mock = Mockery::mock(BkashController::class)->makePartial();
        $mock->shouldReceive('executePayment')->andReturn(json_encode($completed + [
            'statusCode' => '0000', 'transactionStatus' => 'Completed', 'paymentID' => 'PAY1',
        ]));
        $this->app->instance(BkashController::class, $mock);
    }

    private function enrolments()
    {
        return DB::table('batch_students')->where('student_id', $this->studentId)->where('batch_id', $this->batchId)->get();
    }

    public function test_price_comes_from_the_database_not_the_form()
    {
        $this->assertSame('3000', BkashController::priceFor('bdId', $this->durationId));
        $this->assertNull(BkashController::priceFor('bdId', 999999999));
        $this->assertNull(BkashController::priceFor('somethingElse', $this->durationId));
    }

    public function test_starting_a_payment_needs_a_logged_in_student()
    {
        $this->post('/bkash-create', ['payerReference' => $this->studentId . '_bdId_' . $this->durationId . '_1'])
            ->assertRedirect(route('login'));
    }

    public function test_a_full_payment_enrols_the_student()
    {
        $this->fakeGateway(['payerReference' => $this->studentId . '_bdId_' . $this->durationId . '_3000', 'amount' => '3000', 'trxID' => 'TRX100']);

        $this->get('/bkash-callback?paymentID=PAY1&status=success')->assertRedirect('/payment_completed');

        $rows = $this->enrolments();
        $this->assertCount(1, $rows);
        $this->assertSame(1, (int) $rows[0]->enroll_status);
        $this->assertEquals(3000, $rows[0]->paid);
        $this->assertSame(1, DB::table('batch_subscription_history')->where('reference_id', 'TRX100')->count());
    }

    public function test_a_paid_enrolment_sends_the_confirmation_once()
    {
        DB::table('students')->where('id', $this->studentId)->update(['country' => 'Bangladesh', 'mobile' => '01999999882']);
        $this->fakeGateway(['payerReference' => $this->studentId . '_bdId_' . $this->durationId . '_3000', 'amount' => '3000', 'trxID' => 'TRX103']);

        $this->get('/bkash-callback?paymentID=PAY1&status=success')->assertRedirect('/payment_completed');
        $this->get('/bkash-callback?paymentID=PAY1&status=success')->assertRedirect('/payment_completed');

        $sent = app(\App\Otp\Otp::class)->sent;
        $this->assertCount(1, $sent);
        $this->assertSame('(PURE BASIC) Your payment of Tk 3,000 is received. Your subscription for Fixture batch is activated for next 180 days.', $sent[0][1]);
    }

    public function test_the_completed_page_shows_the_enrolment_just_paid_for()
    {
        DB::table('memberships')->where('id', $this->batchId)->update(['plan' => '67th Online Post Graduation Batch']);
        DB::table('batchpackages')->insert(['batch_id' => $this->batchId, 'title' => 'x', 'fild_6' => 'https://chat.whatsapp.com/Pc123', 'status' => 1]);
        $this->fakeGateway(['payerReference' => $this->studentId . '_bdId_' . $this->durationId . '_3000', 'amount' => '3000', 'trxID' => 'TRX104']);
        $this->get('/bkash-callback?paymentID=PAY1&status=success')->assertRedirect('/payment_completed')->assertSessionHas('enrolment');

        $token = DB::table('students')->where('id', $this->studentId)->value('api_token');
        $this->withSession(['id' => $this->studentId, 'api_token' => $token, 'enrolment' => $this->enrolments()[0]->id])
            ->get('/payment_completed')->assertOk()
            ->assertSee('Payment successful')->assertSee('67th Online Post Graduation Batch')
            ->assertSee('TRX104')->assertSee('৳3,000')->assertSee('180 days left')
            ->assertSee('https://chat.whatsapp.com/Pc123')->assertSee(url('batch/' . $this->batchId . '/subjects'));
    }

    /** Old attack: reference "..._1" made bKash charge 1 taka for a 3000 taka course. */
    public function test_an_underpaid_payment_does_not_enrol()
    {
        $this->fakeGateway(['payerReference' => $this->studentId . '_bdId_' . $this->durationId . '_1', 'amount' => '1', 'trxID' => 'TRX101']);

        $this->get('/bkash-callback?paymentID=PAY1&status=success')->assertSessionHas('error');

        $this->assertCount(0, $this->enrolments());
        $this->assertSame(0, DB::table('batch_subscription_history')->where('reference_id', 'TRX101')->count());
    }

    public function test_replaying_a_callback_records_the_payment_once()
    {
        $this->fakeGateway(['payerReference' => $this->studentId . '_bdId_' . $this->durationId . '_3000', 'amount' => '3000', 'trxID' => 'TRX102']);

        $this->get('/bkash-callback?paymentID=PAY1&status=success');
        DB::table('batch_students')->where('student_id', $this->studentId)->update(['subscription_end' => '2030-01-01 00:00:00']);
        $this->get('/bkash-callback?paymentID=PAY1&status=success')->assertRedirect('/payment_completed');

        $this->assertSame(1, DB::table('batch_subscription_history')->where('reference_id', 'TRX102')->count());
        $this->assertSame('2030-01-01 00:00:00', $this->enrolments()[0]->subscription_end);
    }

    public function test_payment_for_an_unknown_student_is_not_applied()
    {
        $this->fakeGateway(['payerReference' => '999999999_bdId_' . $this->durationId . '_3000', 'amount' => '3000', 'trxID' => 'TRX103']);

        $this->get('/bkash-callback?paymentID=PAY1&status=success')->assertSessionHas('error');
        $this->assertSame(0, DB::table('batch_subscription_history')->where('reference_id', 'TRX103')->count());
    }
    private function payOnce($trx)
    {
        $this->fakeGateway(['payerReference' => $this->studentId . '_bdId_' . $this->durationId . '_3000', 'amount' => '3000', 'trxID' => $trx]);
        $this->get('/bkash-callback?paymentID=PAY1&status=success')->assertRedirect('/payment_completed');
        return $this->enrolments()->sortByDesc('id')->first();
    }

    public function test_renewing_early_adds_the_days_after_the_current_end()
    {
        \Carbon\Carbon::setTestNow('2026-12-18 10:00:00');
        $this->enrolment($this->studentId, $this->batchId, ['enroll_status' => 1, 'enroll_at' => '2026-07-01 09:00:00',
            'subscription_start' => '2026-07-01 09:00:00', 'subscription_end' => '2027-01-10 09:00:00']);

        $row = $this->payOnce('TRX200');

        $this->assertSame('2027-07-09 09:00:00', $row->subscription_end);       // 10 Jan + 180 days, not 18 Dec + 180
        $this->assertSame('2026-07-01 09:00:00', $row->subscription_start);     // access began in July: kept
        $this->assertSame('2026-07-01 09:00:00', $row->enroll_at);
        $h = DB::table('batch_subscription_history')->where('reference_id', 'TRX200')->first();
        $this->assertSame('2027-01-10 09:00:00', $h->subscription_start);       // the period paid for
        $this->assertSame('2027-07-09 09:00:00', $h->subscription_end);
        \Carbon\Carbon::setTestNow();
    }

    public function test_expired_or_new_access_starts_from_the_payment()
    {
        \Carbon\Carbon::setTestNow('2026-12-18 10:00:00');
        $this->enrolment($this->studentId, $this->batchId, ['enroll_status' => 1, 'subscription_start' => '2026-01-01 00:00:00',
            'subscription_end' => '2026-06-30 00:00:00']);
        $row = $this->payOnce('TRX201');
        $this->assertSame('2027-06-16 10:00:00', $row->subscription_end);
        $this->assertSame('2026-12-18 10:00:00', $row->subscription_start);
        \Carbon\Carbon::setTestNow();
    }

    public function test_pending_enrolment_with_a_future_end_is_not_treated_as_running()
    {
        \Carbon\Carbon::setTestNow('2026-12-18 10:00:00');
        $this->enrolment($this->studentId, $this->batchId, ['enroll_status' => 0, 'subscription_end' => '2027-03-01 00:00:00']);
        $this->assertSame('2027-06-16 10:00:00', $this->payOnce('TRX202')->subscription_end);
        \Carbon\Carbon::setTestNow();
    }

    public function test_fixed_end_package_never_shortens_a_later_end()
    {
        $now = \Carbon\Carbon::parse('2026-12-18 10:00:00');
        $fixed = (object) ['bd_duration' => 30, 'subscription_end' => '2027-02-01 00:00:00'];
        $running = (object) ['enroll_status' => 1, 'subscription_start' => '2026-06-01 00:00:00', 'subscription_end' => '2027-05-01 00:00:00'];

        $this->assertSame('2027-02-01 00:00:00', BkashController::paidPeriod(null, $fixed, $now)['end']);
        $this->assertSame('2027-05-01 00:00:00', BkashController::paidPeriod($running, $fixed, $now)['end']);
    }
}
