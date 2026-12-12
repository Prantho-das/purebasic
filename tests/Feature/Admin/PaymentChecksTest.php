<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PaymentChecksTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $student;
    private $batch;
    private $enrolment;
    private $first;
    private $copy;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
        DB::table('paidmembers')->delete();
        $this->student = $this->student(['name' => 'Paid Twice']);
        $this->batch = $this->batch();
        // Price 10000, one real payment of 10000 approved twice -> paid shows 20000.
        $this->enrolment = $this->enrolment($this->student, $this->batch, ['enroll_status' => 1, 'payable' => 10000, 'paid' => 20000]);
        $this->first = $this->payment($this->student, $this->batch, ['amount' => 10000, 'transaction' => 'ABC123XYZ9', 'is_approve' => 1]);
        $this->copy = $this->payment($this->student, $this->batch, ['amount' => 10000, 'transaction' => 'ABC123XYZ9', 'is_approve' => 1]);
    }

    private function groups($kind, $show = null)
    {
        return $this->get('/admin/payment-checks?kind=' . $kind . ($show ? '&show=' . $show : ''))->assertOk()->viewData('list');
    }

    public function test_finds_each_kind()
    {
        $other = $this->student();
        $this->payment($other, $this->batch, ['amount' => 500, 'transaction' => 'SHARED1234', 'is_approve' => 1]);
        $this->payment($this->student, $this->batch, ['amount' => 500, 'transaction' => 'SHARED1234', 'is_approve' => 0]);
        $this->payment($other, $this->batch, ['amount' => 700, 'transaction' => 'offline', 'is_approve' => 1]);   // cash placeholder: left out
        $this->payment($other, $this->batch, ['amount' => 700, 'transaction' => 'offline', 'is_approve' => 1]);

        $twice = $this->groups('twice');
        $this->assertCount(1, $twice);
        $this->assertSame(10000.0, (float) $twice[0]->extra);
        $this->assertSame(['trx:shared1234'], $this->groups('shared')->pluck('ref')->all());
        // Every approved payment of $other: $other has no enrolment in the batch.
        $expected = DB::table('paidmembers')->where('student_id', $other)->where('is_approve', 1)->orderBy('id', 'desc')->pluck('id')
            ->map(function ($id) { return 'pay:' . $id; })->all();
        $this->assertSame($expected, $this->groups('unlinked')->pluck('ref')->all());
        $this->assertSame(['enr:' . $this->enrolment], $this->groups('overpaid')->pluck('ref')->all());
    }

    public function test_remove_copy_lowers_paid_and_undo_restores_it()
    {
        $this->post('/admin/payment-checks/remove/' . $this->copy, ['lower_paid' => 1, 'note' => 'Same bKash payment'])
            ->assertSessionHas('success');
        $this->assertSame(2, (int) $this->row('paidmembers', $this->copy)->status);
        $this->assertSame(10000.0, (float) $this->row('batch_students', $this->enrolment)->paid);
        $this->assertCount(0, $this->groups('twice'));
        $this->assertCount(1, $this->groups('twice', 'fixed'));

        // The last approved copy is not a duplicate any more.
        $this->post('/admin/payment-checks/remove/' . $this->first, ['lower_paid' => 1])->assertSessionHas('error');
        $this->assertSame(1, (int) $this->row('paidmembers', $this->first)->status);

        $review = DB::table('payment_reviews')->value('id');
        $this->post('/admin/payment-checks/undo/' . $review)->assertSessionHas('success');
        $this->assertSame(1, (int) $this->row('paidmembers', $this->copy)->status);
        $this->assertSame(20000.0, (float) $this->row('batch_students', $this->enrolment)->paid);
        $this->post('/admin/payment-checks/undo/' . $review)->assertSessionHas('error');
        $this->assertSame(1, DB::table('admin_activity_log')->where('action', 'payment_check.remove_copy')->count());
    }

    public function test_remove_copy_without_lowering_paid()
    {
        $this->post('/admin/payment-checks/remove/' . $this->copy)->assertSessionHas('success');
        $this->assertSame(20000.0, (float) $this->row('batch_students', $this->enrolment)->paid);
        $this->assertNull(DB::table('payment_reviews')->value('paid_adjust'));
    }

    public function test_looks_fine_moves_to_checked_and_back()
    {
        $this->post('/admin/payment-checks/ok', ['kind' => 'twice', 'ref' => 'trx:abc123xyz9', 'note' => 'Paid twice on purpose'])
            ->assertSessionHas('success');
        $this->assertCount(0, $this->groups('twice'));
        $this->assertCount(1, $this->groups('twice', 'checked'));
        $this->post('/admin/payment-checks/ok', ['kind' => 'twice', 'ref' => 'trx:abc123xyz9'])->assertSessionHas('error');
        $this->post('/admin/payment-checks/ok', ['kind' => 'nope', 'ref' => 'x'])->assertSessionHas('error');

        $this->post('/admin/payment-checks/undo/' . DB::table('payment_reviews')->value('id'))->assertSessionHas('success');
        $this->assertCount(1, $this->groups('twice'));
        $this->assertSame(10000.0, (float) $this->row('batch_students', $this->enrolment)->payable);   // nothing else changed
    }
}
