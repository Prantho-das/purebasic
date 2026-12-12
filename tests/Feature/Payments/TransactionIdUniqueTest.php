<?php

namespace Tests\Feature\Payments;

use App\Support\TransactionId;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

class TransactionIdUniqueTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $me;
    private $other;
    private $batch;

    protected function setUp()
    {
        parent::setUp();
        $this->me = $this->student(['name' => 'Me']);
        $this->other = $this->student(['name' => 'Other']);
        $this->batch = $this->batch();
        $this->enrolment($this->me, $this->batch);
        $this->payment($this->other, $this->batch, ['transaction' => 'Used8XYZ123']);
    }

    private function signedIn($id)
    {
        return $this->withSession(['id' => $id, 'api_token' => DB::table('students')->where('id', $id)->value('api_token')]);
    }

    public function test_used_id_is_taken_ignoring_case_and_spaces()
    {
        $this->assertTrue(TransactionId::taken('Used8XYZ123'));
        $this->assertTrue(TransactionId::taken('  used8xyz123 '));
        $this->assertFalse(TransactionId::taken('Fresh9ABC456'));
        $this->assertFalse(TransactionId::taken(''));
    }

    public function test_removed_or_rejected_payments_do_not_block()
    {
        $this->payment($this->other, $this->batch, ['transaction' => 'Gone1ABCDEF', 'status' => 2]);
        $this->payment($this->other, $this->batch, ['transaction' => 'Nope2ABCDEF', 'is_approve' => 2]);

        $this->assertFalse(TransactionId::taken('Gone1ABCDEF'));
        $this->assertFalse(TransactionId::taken('Nope2ABCDEF'));
    }

    public function test_own_row_for_the_same_batch_is_not_a_clash()
    {
        $this->payment($this->me, $this->batch, ['transaction' => 'Mine3ABCDEF']);

        $this->assertFalse(TransactionId::taken('Mine3ABCDEF', ['student_id' => $this->me, 'batch_id' => $this->batch]));
        $this->assertTrue(TransactionId::taken('Mine3ABCDEF', ['student_id' => $this->me, 'batch_id' => $this->batch + 1]));
    }

    public function test_website_payment_form_refuses_a_used_id()
    {
        $before = DB::table('paidmembers')->count();

        $this->signedIn($this->me)->from('/payment/' . $this->batch)
            ->post('/student/paidmember', ['id' => $this->me, 'batch_id' => $this->batch, 'mar' => 'Bkash', 'taka' => 500, 'transaction' => ' used8xyz123'])
            ->assertRedirect('/payment/' . $this->batch)
            ->assertSessionHasErrors(['transaction' => TransactionId::MESSAGE]);

        $this->assertSame($before, DB::table('paidmembers')->count());
    }

    public function test_api_refuses_a_used_id()
    {
        // The API routes are commented out in routes/api.php; call the controller so the check is ready if they return.
        $before = DB::table('paidmembers')->count();
        $req = \Illuminate\Http\Request::create('/api/make_payment', 'POST', [
            'student_id' => $this->me, 'batch_id' => $this->batch, 'sub_id' => 1, 'amount' => 500, 'mar' => 'Bkash', 'transaction' => 'USED8XYZ123']);

        $res = app(\App\Http\Controllers\Api\PaymentController::class)->makePayment($req);

        $this->assertSame(TransactionId::MESSAGE, json_decode($res->getContent(), true)['errors']['transaction']);
        $this->assertSame($before, DB::table('paidmembers')->count());
    }
}
