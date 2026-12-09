<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BulkSettlementTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $batch;
    private $old1;
    private $old2;
    private $running;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
        $this->batch = $this->batch(['plan' => 'Bulk test batch']);
        // Two old enrolments with dues (subscription over), one still running, one pending (not a debt).
        $this->old1 = $this->enrolment($this->student(['name' => 'Old One']), $this->batch,
            ['enroll_status' => 1, 'payable' => 3000, 'paid' => 1000, 'created_at' => '2022-01-10 10:00:00', 'subscription_end' => '2022-07-10 10:00:00']);
        $this->old2 = $this->enrolment($this->student(['name' => 'Old Two']), $this->batch,
            ['enroll_status' => 1, 'payable' => 5000, 'paid' => 0, 'created_at' => '2023-02-01 10:00:00', 'subscription_end' => '2023-08-01 10:00:00']);
        $this->running = $this->enrolment($this->student(['name' => 'Still Running']), $this->batch,
            ['enroll_status' => 1, 'payable' => 4000, 'paid' => 0, 'created_at' => date('Y-m-d H:i:s'), 'subscription_end' => date('Y-m-d H:i:s', strtotime('+60 days'))]);
        $this->enrolment($this->student(), $this->batch, ['enroll_status' => 0, 'payable' => 3000, 'paid' => 0]);
    }

    private function criteria(array $over = [])
    {
        return $over + ['kind' => 'paid', 'batch' => $this->batch, 'sub' => 'over', 'received_on' => '2023-12-31',
                'note' => 'Reconciled from the office register'];
    }

    private function preview(array $over = [])
    {
        return $this->get('/admin/dues/bulk?' . http_build_query($this->criteria($over) + ['preview' => 1]))->assertOk();
    }

    private function runBulk(array $over = [], $fingerprint = null, array $skip = [])
    {
        $c = $this->criteria($over);
        $fingerprint = $fingerprint ?: $this->preview($over)->viewData('fingerprint');
        return $this->post('/admin/dues/bulk', $c + ['fingerprint' => $fingerprint, 'skip' => $skip, 'checked' => 1]);
    }

    private function due($id)
    {
        $e = $this->row('batch_students', $id);
        return (float) $e->payable - (float) $e->paid;
    }

    public function test_preview_lists_exactly_the_matching_rows_and_saves_nothing()
    {
        $rows = $this->preview()->viewData('rows');
        $this->assertSame([$this->old1, $this->old2], $rows->pluck('id')->map('intval')->all());
        $this->assertSame(7000.0, (float) $rows->sum('due'));
        $this->assertSame(0, DB::table('enrolment_settlements')->count());

        // Narrower: enrolled before 2023.
        $this->assertSame([$this->old1], $this->preview(['before' => '2023-01-01'])->viewData('rows')->pluck('id')->map('intval')->all());
        // "any" includes the running one too.
        $this->assertCount(3, $this->preview(['sub' => 'any'])->viewData('rows'));
    }

    public function test_preview_needs_kind_note_and_date()
    {
        $res = $this->get('/admin/dues/bulk?' . http_build_query(['batch' => $this->batch, 'preview' => 1]))->assertOk();
        $this->assertNull($res->viewData('rows'));
        $this->assertCount(2, $res->viewData('problems')); // kind, note
        $res = $this->get('/admin/dues/bulk?' . http_build_query(['kind' => 'paid', 'note' => 'x', 'preview' => 1]))->assertOk();
        $this->assertNull($res->viewData('rows')); // paid without date
    }

    public function test_run_settles_the_previewed_rows_in_one_bulk()
    {
        $history = DB::table('batch_subscription_history')->count();
        $res = $this->runBulk();
        $s = DB::table('enrolment_settlements')->get();
        $this->assertCount(2, $s);
        $bulkId = $s[0]->bulk_id;
        $this->assertNotEmpty($bulkId);
        $this->assertSame($bulkId, $s[1]->bulk_id);
        $res->assertRedirect(url('/admin/dues') . '?tab=settled&bulk=' . $bulkId)->assertSessionHas('success');

        $this->assertSame(0.0, $this->due($this->old1));
        $this->assertSame(0.0, $this->due($this->old2));
        $this->assertSame(4000.0, $this->due($this->running)); // not selected
        $this->assertSame(3000.0, (float) $this->row('batch_students', $this->old1)->paid);
        $this->assertSame('2023-12-31', $s[0]->received_on);
        $this->assertSame('Reconciled from the office register', $s[0]->note);
        $this->assertSame(1, DB::table('admin_activity_log')->where('action', 'enrolment.settle_bulk')->count());
        $this->assertSame($history, DB::table('batch_subscription_history')->count());

        $this->get('/admin/dues?tab=settled&bulk=' . $bulkId)->assertOk()->assertSee('Undo whole bulk');
    }

    public function test_waived_lowers_payable()
    {
        $this->runBulk(['kind' => 'waived', 'received_on' => null]);
        $e = $this->row('batch_students', $this->old2);
        $this->assertSame(0.0, (float) $e->payable);
        $this->assertSame(0.0, $this->due($this->old2));
    }

    public function test_skipped_rows_are_left_alone()
    {
        $this->runBulk([], null, [$this->old2]);
        $this->assertSame(0.0, $this->due($this->old1));
        $this->assertSame(5000.0, $this->due($this->old2));
        $this->assertSame(1, DB::table('enrolment_settlements')->count());
    }

    public function test_a_change_after_the_preview_refuses_the_whole_run()
    {
        $fingerprint = $this->preview()->viewData('fingerprint');
        DB::table('batch_students')->where('id', $this->old2)->update(['paid' => 100]); // a payment came in
        $this->runBulk([], $fingerprint)->assertSessionHas('error');
        $this->assertSame(0, DB::table('enrolment_settlements')->count());
        $this->assertSame(2000.0, $this->due($this->old1));
    }

    public function test_run_needs_the_confirm_tick_and_a_note()
    {
        $fingerprint = $this->preview()->viewData('fingerprint');
        $this->post('/admin/dues/bulk', $this->criteria() + ['fingerprint' => $fingerprint])->assertSessionHasErrors('checked');
        $this->post('/admin/dues/bulk', $this->criteria(['note' => '']) + ['fingerprint' => $fingerprint, 'checked' => 1])->assertSessionHasErrors('note');
        $this->post('/admin/dues/bulk', $this->criteria(['received_on' => '']) + ['fingerprint' => $fingerprint, 'checked' => 1])->assertSessionHasErrors('received_on');
        $this->assertSame(0, DB::table('enrolment_settlements')->count());
    }

    public function test_undo_whole_bulk_restores_every_due()
    {
        $this->runBulk();
        $bulkId = DB::table('enrolment_settlements')->value('bulk_id');
        $this->post('/admin/dues/bulk/' . $bulkId . '/undo')->assertSessionHas('success');
        $this->assertSame(2000.0, $this->due($this->old1));
        $this->assertSame(5000.0, $this->due($this->old2));
        $this->assertSame(0, DB::table('enrolment_settlements')->whereNull('undone_at')->count());
        $this->post('/admin/dues/bulk/' . $bulkId . '/undo')->assertSessionHas('error'); // nothing left
    }

    public function test_staff_cannot_bulk_settle()
    {
        $staff = new User(['name' => 'Staff', 'email' => 'staff@example.test']);
        $staff->id = 990002;
        $staff->role = 'staff';
        $fingerprint = $this->preview()->viewData('fingerprint');
        $this->actingAs($staff);

        $this->get('/admin/dues/bulk')->assertStatus(403);
        $this->post('/admin/dues/bulk', $this->criteria() + ['fingerprint' => $fingerprint, 'checked' => 1])->assertStatus(403);
        $this->post('/admin/dues/bulk/00000000-0000-0000-0000-000000000000/undo')->assertStatus(403);
        $this->get('/admin/dues')->assertOk()->assertDontSee('Bulk settle');
        $this->assertSame(0, DB::table('enrolment_settlements')->count());
    }
}
