<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Batches and Durations & fees: add/edit forms, validation, kept type, logging. */
class BatchFormTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_forms_render()
    {
        $this->get('/admin/addmition/batch/add')->assertOk()->assertSee('Add batch')->assertDontSee('is-invalid');
        $id = $this->batch(['plan' => 'Zz Form Batch', 'type' => 'online']);
        $html = $this->get('/admin/addmition/batch/edit/' . $id)->assertOk()->getContent();
        $this->assertRegExp('#<option value="online"\s+selected\s*>Online</option>#', $html);   // the old form always showed Medicine
        $this->assertContains('students can', $html);   // no duration yet
        $this->get('/admin/addmition/batch/edit/99999999')->assertNotFound();
    }

    public function test_add_and_edit_batch()
    {
        $this->post('/admin/addmition/batch/add', ['plan' => 'Zz New Batch', 'type' => 'dentistry', 'courier' => 1, 'subscription_days' => ''])
            ->assertSessionHasNoErrors();
        $row = DB::table('memberships')->where('plan', 'Zz New Batch')->first();
        $this->assertSame((int) $row->id, (int) $row->batch_id);
        $this->assertSame(1, (int) $row->courier);
        $this->assertSame(0, (int) $row->subscription_days);
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'batch.create')->where('subject_id', $row->id)->exists());

        $this->post('/admin/addmition/batch/update', ['id' => $row->id, 'plan' => 'Zz Renamed Batch', 'type' => 'dentistry', 'subscription_days' => '60'])
            ->assertRedirect('/admin/addmition/batch/edit/' . $row->id);
        $after = $this->row('memberships', $row->id);
        $this->assertSame('Zz Renamed Batch', $after->plan);
        $this->assertSame(60, (int) $after->subscription_days);
        $this->assertSame(0, (int) $after->courier);   // unticked
        $this->assertSame($row->created_at, $after->created_at);

        $this->post('/admin/addmition/batch/update', ['id' => $row->id, 'plan' => '', 'type' => 'nonsense', 'subscription_days' => 'x'])
            ->assertSessionHasErrors(['plan', 'type', 'subscription_days']);
    }

    public function test_an_old_type_is_kept()
    {
        $id = $this->batch(['plan' => 'Zz Odd Type', 'type' => 'workshop']);
        $this->post('/admin/addmition/batch/update', ['id' => $id, 'plan' => 'Zz Odd Type', 'type' => 'workshop'])->assertSessionHasNoErrors();
        $this->assertSame('workshop', $this->row('memberships', $id)->type);
    }

    public function test_durations_are_validated_and_logged()
    {
        $batch = $this->batch(['plan' => 'Zz Duration Batch']);
        $this->post('/admin/admission/storebatchduration', ['batch_id' => $batch, 'batch_duration' => '', 'batch_fee' => '-5'])
            ->assertSessionHasErrors(['batch_duration', 'batch_fee']);

        $this->post('/admin/admission/storebatchduration', ['batch_id' => $batch, 'batch_duration' => '180', 'batch_fee' => '9500', 'information' => 'With notes'])
            ->assertSessionHasNoErrors();
        $d = DB::table('batch_duration')->where('bd_batch_id', (string) $batch)->first();
        $this->assertSame(180, (int) $d->bd_duration);
        $this->assertNull($d->subscription_end);

        $this->get('/admin/admission/editbatchduration/' . $d->bd_id)->assertOk()->assertSee('Zz Duration Batch');
        $this->post('/admin/admission/updatebatchduration', ['bd_id' => $d->bd_id, 'batch_duration' => '180', 'batch_fee' => '10000', 'information' => 'With notes', 'subscription_end' => '2027-03-01'])
            ->assertSessionHas('success');
        $after = DB::table('batch_duration')->where('bd_id', $d->bd_id)->first();
        $this->assertSame(10000, (int) $after->bd_fee);
        $this->assertSame('2027-03-01 23:59:59', $after->subscription_end);
        $log = json_decode(DB::table('admin_activity_log')->where('action', 'batch_duration.update')->where('subject_id', $d->bd_id)->value('after'), true);
        $this->assertSame(['bd_fee', 'subscription_end'], array_keys($log));
    }
}
