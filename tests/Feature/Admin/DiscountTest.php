<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DiscountTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $student;
    private $batch;
    private $enrolment;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
        $this->student = $this->student(['name' => 'Gets Discount']);
        $this->batch = $this->batch();
        // Approved, payable 4000, paid 1000 -> due 3000.
        $this->enrolment = $this->enrolment($this->student, $this->batch, ['enroll_status' => 1, 'payable' => 4000, 'paid' => 1000]);
    }

    private function renewal(array $over = [])
    {
        return DB::table('batch_subscription_history')->insertGetId($over + [
            'student_id' => $this->student, 'batch_id' => $this->batch, 'paid' => 1000,
            'reference_id' => 'TRX-DISC', 'created_at' => '2026-12-05 10:00:00',
        ]);
    }

    public function test_discount_by_amount_lowers_the_price_without_a_reason()
    {
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'discount', 'discount_type' => 'amount', 'amount' => 500])
            ->assertRedirect('/admin/dues')->assertSessionHas('success');

        $e = $this->row('batch_students', $this->enrolment);
        $this->assertSame(3500.0, (float) $e->payable);
        $this->assertSame(1000.0, (float) $e->paid);
        $s = DB::table('enrolment_settlements')->where('batch_student_id', $this->enrolment)->first();
        $this->assertSame('discount', $s->kind);
        $this->assertNull($s->history_id);
        $this->assertSame(1, DB::table('admin_activity_log')->where('action', 'enrolment.settle_discount')->count());
    }

    public function test_discount_by_percent_is_worked_out_on_the_server()
    {
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'discount', 'discount_type' => 'percent', 'percent' => 12.5, 'amount' => 1])
            ->assertSessionHas('success');

        $s = DB::table('enrolment_settlements')->where('batch_student_id', $this->enrolment)->first();
        $this->assertSame(500.0, (float) $s->amount);            // 12.5% of 4000, the typed amount is ignored
        $this->assertSame('12.5% of ৳4,000', $s->reference);
        $this->assertSame(3500.0, (float) $this->row('batch_students', $this->enrolment)->payable);
    }

    public function test_discount_cannot_exceed_the_due_or_100_percent()
    {
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'discount', 'amount' => 3001])->assertSessionHas('error');
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'discount', 'discount_type' => 'percent', 'percent' => 101])
            ->assertSessionHasErrors('percent');
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'discount', 'discount_type' => 'percent', 'percent' => 100])
            ->assertSessionHas('error');                          // 4000 is more than the 3000 due
        $this->assertSame(0, DB::table('enrolment_settlements')->count());
        $this->assertSame(4000.0, (float) $this->row('batch_students', $this->enrolment)->payable);
    }

    public function test_discount_from_a_renewal_is_linked_and_shown_on_renewal_history()
    {
        $renewal = $this->renewal();
        $this->get('/admin/dues/' . $this->enrolment . '?kind=discount&renewal=' . $renewal)->assertOk()
            ->assertSee('name="renewal" value="' . $renewal . '"');

        $back = url('/admin/payment_history');
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'discount', 'amount' => 300, 'renewal' => $renewal, 'back' => $back])
            ->assertRedirect($back);
        $this->assertSame($renewal, (int) DB::table('enrolment_settlements')->value('history_id'));

        $res = $this->post('/admin/payment_history/loadData', ['year' => 2026, 'month' => 12, 'batch_id' => $this->batch])->assertOk();
        $this->assertSame([$renewal => 300.0], array_map('floatval', $res->viewData('discounts')));
        $this->assertSame(300.0, (float) $res->viewData('totalDiscount'));
        $res->assertSee('?renewal=' . $renewal);                 // still 2700 due: the button stays

        // Undone discounts no longer count.
        $this->post('/admin/dues/settlements/' . DB::table('enrolment_settlements')->value('id') . '/undo')->assertSessionHas('success');
        $res = $this->post('/admin/payment_history/loadData', ['year' => 2026, 'month' => 12, 'batch_id' => $this->batch]);
        $this->assertSame([], $res->viewData('discounts'));
        $this->assertSame(4000.0, (float) $this->row('batch_students', $this->enrolment)->payable);
    }

    public function test_renewal_of_another_student_is_refused()
    {
        $other = $this->renewal(['student_id' => $this->student(['name' => 'Someone else'])]);
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'discount', 'amount' => 300, 'renewal' => $other])
            ->assertSessionHas('error');
        $this->assertSame(0, DB::table('enrolment_settlements')->count());
    }

    public function test_no_discount_button_when_nothing_is_due()
    {
        DB::table('batch_students')->where('id', $this->enrolment)->update(['paid' => 4000]);
        $renewal = $this->renewal();
        $this->post('/admin/payment_history/loadData', ['year' => 2026, 'month' => 12, 'batch_id' => $this->batch])
            ->assertOk()->assertDontSee('?renewal=' . $renewal);
    }

    public function test_bulk_settlement_does_not_offer_discount()
    {
        $res = $this->get('/admin/dues/bulk?' . http_build_query(['kind' => 'discount', 'note' => 'x', 'preview' => 1]))->assertOk();
        $this->assertNotEmpty($res->viewData('problems'));
    }
}
