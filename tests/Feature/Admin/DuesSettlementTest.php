<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DuesSettlementTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $enrolment;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
        // Approved, payable 3000, paid 500 -> due 2500.
        $this->enrolment = $this->enrolment($this->student(['name' => 'Owes Money']), $this->batch(),
            ['enroll_status' => 1, 'payable' => 3000, 'paid' => 500, 'created_at' => '2022-01-10 10:00:00']);
    }

    private function due()
    {
        $e = $this->row('batch_students', $this->enrolment);
        return (float) $e->payable - (float) $e->paid;
    }

    public function test_outstanding_list_shows_approved_dues_only()
    {
        $this->enrolment($this->student(), $this->batch(), ['enroll_status' => 0, 'payable' => 3000, 'paid' => 0]); // pending: not a debt
        $res = $this->get('/admin/dues?q=Owes')->assertOk();
        $this->assertSame(1, $res->viewData('items')->total());
        $this->assertSame(2500.0, (float) $res->viewData('summary')->total);
    }

    public function test_paid_earlier_adds_to_paid_and_records_everything()
    {
        $history = DB::table('batch_subscription_history')->count();

        $this->post('/admin/dues/' . $this->enrolment, [
            'kind' => 'paid', 'amount' => 1000, 'received_on' => '2023-03-01', 'reference' => 'Receipt 42',
        ])->assertRedirect('/admin/dues')->assertSessionHas('success');

        $e = $this->row('batch_students', $this->enrolment);
        $this->assertSame(1500.0, (float) $e->paid);
        $this->assertSame(3000.0, (float) $e->payable);

        $s = DB::table('enrolment_settlements')->where('batch_student_id', $this->enrolment)->first();
        $this->assertSame('paid', $s->kind);
        $this->assertSame('2023-03-01', $s->received_on);
        $this->assertSame(500.0, (float) $s->paid_before);
        $this->assertSame(1500.0, (float) $s->paid_after);
        $this->assertSame(990001, (int) $s->created_by);
        $this->assertSame(1, DB::table('admin_activity_log')->where('action', 'enrolment.settle_paid')->count());
        // Old money is not booked as today's income.
        $this->assertSame($history, DB::table('batch_subscription_history')->count());
    }

    public function test_waived_lowers_payable_and_needs_a_reason()
    {
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'waived', 'amount' => 2500])
            ->assertSessionHasErrors('note');
        $this->assertSame(2500.0, $this->due());

        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'waived', 'amount' => 2500, 'note' => 'Old batch, agreed discount'])
            ->assertSessionHas('success');
        $e = $this->row('batch_students', $this->enrolment);
        $this->assertSame(500.0, (float) $e->payable);
        $this->assertSame(500.0, (float) $e->paid);
        $this->assertSame(0.0, $this->due());
    }

    public function test_invalid_settlements_are_refused_and_change_nothing()
    {
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'paid', 'amount' => 2501, 'received_on' => '2023-01-01'])
            ->assertSessionHas('error');
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'paid', 'amount' => 100])
            ->assertSessionHasErrors('received_on');
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'paid', 'amount' => 100, 'received_on' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors('received_on');
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'gift', 'amount' => 100])
            ->assertSessionHasErrors('kind');

        $this->assertSame(2500.0, $this->due());
        $this->assertSame(0, DB::table('enrolment_settlements')->count());
    }

    public function test_undo_restores_the_due_once()
    {
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'paid', 'amount' => 2500, 'received_on' => '2023-01-01']);
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'paid', 'amount' => 1, 'received_on' => '2023-01-01'])
            ->assertSessionHas('error');   // nothing due any more
        $id = DB::table('enrolment_settlements')->value('id');

        $this->post('/admin/dues/settlements/' . $id . '/undo')->assertSessionHas('success');
        $this->assertSame(2500.0, $this->due());
        $this->assertNotNull(DB::table('enrolment_settlements')->where('id', $id)->value('undone_at'));

        $this->post('/admin/dues/settlements/' . $id . '/undo')->assertSessionHas('error');
        $this->assertSame(2500.0, $this->due());
        $this->assertSame(1, DB::table('admin_activity_log')->where('action', 'enrolment.settle_undo')->count());
    }

    public function test_returns_to_the_filtered_list_but_never_elsewhere()
    {
        $list = url('/admin/dues') . '?sub=over';
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'paid', 'amount' => 10, 'received_on' => '2023-01-01', 'back' => $list])
            ->assertRedirect($list);
        $this->post('/admin/dues/' . $this->enrolment, ['kind' => 'paid', 'amount' => 10, 'received_on' => '2023-01-01', 'back' => 'https://evil.example/'])
            ->assertRedirect('/admin/dues');
    }
}
