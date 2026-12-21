<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Notices: add to batches or the website, validation, edit with or without "show as new again", view page. */
class NoticeFormTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_forms_render()
    {
        $this->get('/admin/add/notice')->assertOk()->assertSee('Add notice')->assertSee('Students of these batches')->assertDontSee('is-invalid');
        $id = DB::table('notices')->insertGetId(['name' => 'Zz Public notice', 'batch_id' => 'public', 'notice' => 'Hello', 'status' => 1, 'created_at' => now()]);
        $this->get('/admin/edit/notice/' . $id)->assertOk()->assertSee('Zz Public notice')->assertSee('The website (everyone)');
        $this->get('/admin/view/notice/' . $id)->assertOk()->assertSee('Zz Public notice')->assertSee('Read by');
        $this->get('/admin/view/notice/99999999')->assertRedirect('/admin/all/notice')->assertSessionHas('error', 'Notice #99999999 doesn’t exist.');
        // Deleted: edit / view say so instead of a bare 404
        $this->post('/admin/delete/notice/' . $id)->assertSessionHas('success');
        $this->get('/admin/edit/notice/' . $id)->assertRedirect('/admin/all/notice');
        $this->assertContains('“Zz Public notice” was deleted', session('error'));
        $this->get('/admin/all/notice')->assertSee('Zz Public notice” was deleted');
    }

    public function test_add_to_two_batches_makes_one_notice_each_and_logs_them()
    {
        $a = $this->batch(['plan' => 'Zz Notice A']);
        $b = $this->batch(['plan' => 'Zz Notice B']);
        $this->post('/admin/upload/notice', ['title' => 'Zz Two batches', 'audience' => 'batches', 'batch' => [$a, $b], 'notic' => '<p>Hi</p>', 'link' => ''])
            ->assertRedirect('/admin/all/notice')->assertSessionHas('success');

        $rows = DB::table('notices')->where('name', 'Zz Two batches')->orderBy('batch_id')->get();
        $this->assertSame([(string) $a, (string) $b], $rows->pluck('batch_id')->sort()->values()->all());
        $this->assertNull($rows[0]->link);
        $this->assertSame(2, DB::table('admin_activity_log')->where('action', 'notice.create')->whereIn('subject_id', $rows->pluck('id'))->count());
    }

    public function test_validation()
    {
        $this->post('/admin/upload/notice', ['title' => '', 'audience' => 'batches'])->assertSessionHasErrors(['title', 'batch']);
        $this->post('/admin/upload/notice', ['title' => 'Zz Bad batch', 'audience' => 'batches', 'batch' => [99999999]])->assertSessionHasErrors('batch.0');
        $this->assertFalse(DB::table('notices')->where('name', 'Zz Bad batch')->exists());

        $this->post('/admin/upload/notice', ['title' => 'Zz Website', 'audience' => 'public'])->assertSessionHasNoErrors();
        $this->assertSame('public', DB::table('notices')->where('name', 'Zz Website')->value('batch_id'));
    }

    public function test_edit_keeps_read_marks_when_unticked_and_clears_them_by_default()
    {
        $id = DB::table('notices')->insertGetId(['name' => 'Zz Read', 'batch_id' => 'public', 'notice' => '<p>One</p>', 'status' => 1, 'created_at' => now()]);
        DB::table('notification_history')->insert([['user_id' => 1, 'notice_id' => $id], ['user_id' => 2, 'notice_id' => $id]]);

        $this->post('/admin/update/notice', ['id' => $id, 'title' => 'Zz Read', 'notic' => '<p>One, fixed</p>'])->assertSessionHas('success');
        $this->assertSame(2, DB::table('notification_history')->where('notice_id', $id)->count());

        $this->post('/admin/update/notice', ['id' => $id, 'title' => 'Zz Read', 'notic' => '<p>Two</p>', 'mark_unread' => 1]);
        $this->assertSame(0, DB::table('notification_history')->where('notice_id', $id)->count());
        $log = DB::table('admin_activity_log')->where('action', 'notice.update')->where('subject_id', $id)->orderBy('id', 'desc')->first();
        $this->assertSame(2, json_decode($log->after, true)['read_marks_cleared']);

        // saving without a change clears nothing
        DB::table('notification_history')->insert(['user_id' => 3, 'notice_id' => $id]);
        $this->post('/admin/update/notice', ['id' => $id, 'title' => 'Zz Read', 'notic' => '<p>Two</p>', 'mark_unread' => 1])->assertSessionHas('success', 'Nothing changed.');
        $this->assertSame(1, DB::table('notification_history')->where('notice_id', $id)->count());
    }
}
