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
}
