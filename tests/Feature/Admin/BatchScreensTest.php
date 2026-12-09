<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BatchScreensTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_batch_list_shows_fees_cards_and_active_students()
    {
        $sold = $this->batch(['plan' => 'Sold Batch']);
        $bare = $this->batch(['plan' => 'Bare Batch']);
        DB::table('batch_duration')->insert(['bd_batch_id' => (string) $sold, 'bd_duration' => 230, 'bd_fee' => 12000]);
        DB::table('batchpackages')->insert(['batch_id' => $sold, 'title' => 'Sold card', 'status' => 1, 'showing_status' => 1]);
        $this->enrolment($this->student(), $sold, ['enroll_status' => 1, 'subscription_end' => now()->addDays(5)->toDateTimeString()]);

        $res = $this->get('/admin/addmition/batch?search=Batch')->assertOk();
        $rows = $res->viewData('allbatch')->keyBy('id');
        $this->assertSame(1, (int) $rows[$sold]->active_count);
        $this->assertSame(0, (int) $rows[$bare]->active_count);

        $html = $res->getContent();
        $this->assertContains('230 d · ৳12,000', $html);
        $this->assertContains('Shown', $html);
        $this->assertContains('None', $html);   // the batch without a duration cannot be bought
        $this->assertContains('/admin/batch_student?status=active&batch=' . $sold, $html);
    }

    public function test_archive_and_restore_a_batch_are_logged()
    {
        $id = $this->batch(['plan' => 'Round Trip']);

        $this->post('/admin/addmition/batch/delete/' . $id)->assertRedirect('/admin/addmition/batch')->assertSessionHas('success');
        $this->assertSame(0, (int) $this->row('memberships', $id)->status);
        $this->assertSame(1, $this->get('/admin/addmition/batch?status=archived&search=Round')->viewData('allbatch')->total());

        $this->post('/admin/addmition/batch/restore/' . $id)->assertSessionHas('success');
        $this->assertSame(1, (int) $this->row('memberships', $id)->status);
        $this->assertSame(['batch.archive', 'batch.restore'], DB::table('admin_activity_log')
            ->where('subject_type', 'memberships')->where('subject_id', $id)->orderBy('id')->pluck('action')->all());
    }

    public function test_removing_a_course_card_keeps_the_record()
    {
        $id = DB::table('batchpackages')->insertGetId(['batch_id' => 1, 'title' => 'Keep me', 'status' => 1, 'showing_status' => 1]);

        $this->post('/admin/batchPackage/delete/' . $id)->assertRedirect('/admin/batchPackage')->assertSessionHas('success');

        $this->assertNotNull($this->row('batchpackages', $id));
        $this->assertSame(0, (int) $this->row('batchpackages', $id)->status);
        $this->assertSame(1, DB::table('admin_activity_log')->where('action', 'course_card.archive')->where('subject_id', $id)->count());
        $this->assertNotContains('Keep me', $this->get('/admin/batchPackage')->getContent());
    }

    public function test_add_duration_preselects_the_batch()
    {
        $id = $this->batch(['plan' => 'Preselect Me']);
        $html = $this->get('/admin/admission/addbatchduration?batch=' . $id)->assertOk()->getContent();
        $this->assertRegExp('#<option value="' . $id . '"\s+selected\s*>Preselect Me</option>#', $html);
    }
}
