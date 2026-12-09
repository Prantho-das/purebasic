<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Lectures: add/edit form, validation, batch links changed one by one, creation date kept, old values kept. */
class LectureFormTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $chapter;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
        $subject = DB::table('categories')->where('name', 'Anatomy')->value('id')
            ?: DB::table('categories')->insertGetId(['name' => 'Anatomy']);
        $this->chapter = DB::table('chapters')->insertGetId(['cat_id' => (string) $subject, 'subject' => '', 'name' => 'Zz Chapter', 'status' => 1]);
    }

    private function lecture(array $over = [])
    {
        return DB::table('lecture_sheets')->insertGetId($over + [
            'batch_category' => 0, 'cp_id' => $this->chapter, 'title' => 'Zz Lecture', 'category' => 'Anatomy', 'member_type' => 'premium',
            'video_id' => 3, 'status' => 1, 'created_at' => '2020-01-02 03:04:05', 'youtube_video_id' => 'abcdefghijk',
            'video' => '<iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe>',
        ]);
    }

    private function input(array $over = [])
    {
        return $over + ['title' => 'Zz Lecture', 'category' => 'Anatomy', 'cp_id' => $this->chapter];
    }

    public function test_forms_render_and_view_goes_to_edit()
    {
        $this->get('/admin/add/lecture-sheet?chapter=' . $this->chapter)->assertOk()->assertSee('Add lecture')->assertDontSee('is-invalid');
        $id = $this->lecture(['isExam' => 'yes']);
        $this->get('/admin/edit/lecture-sheet/' . $id)->assertOk()->assertSee('Zz Lecture')->assertSee('i.ytimg.com/vi/abcdefghijk');
        $this->get('/admin/view/lecture-sheet/' . $id)->assertRedirect('/admin/edit/lecture-sheet/' . $id);
        $this->get('/admin/edit/lecture-sheet/99999999')->assertNotFound();
    }

    public function test_add_builds_the_player_puts_it_last_and_links_batches()
    {
        $b1 = $this->batch();
        $b2 = $this->batch();
        $this->lecture(['video_id' => 7]);
        $this->post('/admin/upload/lecture-sheet', $this->input([
            'title' => 'Zz Added', 'batch' => [$b1, $b2], 'youtube_video_id' => 'https://youtu.be/ZYXWVUTSRQP?t=3', 'free' => 1,
        ]))->assertSessionHasNoErrors();

        $row = DB::table('lecture_sheets')->where('title', 'Zz Added')->first();
        $this->assertSame('ZYXWVUTSRQP', $row->youtube_video_id);
        $this->assertContains('youtube.com/embed/ZYXWVUTSRQP', $row->video);
        $this->assertEquals(8, $row->video_id);
        $this->assertSame('free', $row->member_type);
        $this->assertSame('Doctor', $row->position);
        $this->assertEqualsCanonicalizing([$b1, $b2], DB::table('lecture_batches')->where('lecture_id', $row->id)->pluck('membershipe_id')->map(function ($v) { return (int) $v; })->all());
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'lecture.create')->where('subject_id', $row->id)->exists());
    }

    public function test_validation()
    {
        $this->post('/admin/upload/lecture-sheet', ['title' => ''])->assertSessionHasErrors(['title', 'category', 'cp_id', 'batch']);
        $this->post('/admin/upload/lecture-sheet', $this->input(['batch' => [$this->batch()], 'youtube_video_id' => 'not a video', 'isExam' => '99999', 'clinical_case' => 1]))
            ->assertSessionHasErrors(['youtube_video_id', 'isExam', 'price']);
    }

    public function test_edit_changes_only_the_batch_links_that_changed_and_keeps_the_creation_date()
    {
        $keep = $this->batch();
        $drop = $this->batch();
        $add = $this->batch();
        $id = $this->lecture(['isExam' => 'yes']);
        DB::table('lecture_batches')->insert([['lecture_id' => $id, 'membershipe_id' => $keep], ['lecture_id' => $id, 'membershipe_id' => $drop]]);
        $keptRow = DB::table('lecture_batches')->where('lecture_id', $id)->where('membershipe_id', $keep)->value('id');

        $this->post('/admin/update/lecture-sheet', $this->input(['id' => $id, 'title' => 'Zz Renamed', 'batch' => [$keep, $add],
            'youtube_video_id' => 'abcdefghijk', 'isExam' => 'yes', 'video_id' => '3']))
            ->assertRedirect('/admin/edit/lecture-sheet/' . $id)->assertSessionHasNoErrors();

        $row = DB::table('lecture_sheets')->where('id', $id)->first();
        $this->assertSame('Zz Renamed', $row->title);
        $this->assertSame('2020-01-02 03:04:05', $row->created_at);
        $this->assertSame('<iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe>', $row->video);   // unchanged id: embed kept
        $this->assertSame('yes', $row->isExam);                                                               // old value kept
        $this->assertSame($keptRow, DB::table('lecture_batches')->where('lecture_id', $id)->where('membershipe_id', $keep)->value('id'));
        $this->assertFalse(DB::table('lecture_batches')->where('lecture_id', $id)->where('membershipe_id', $drop)->exists());
        $this->assertTrue(DB::table('lecture_batches')->where('lecture_id', $id)->where('membershipe_id', $add)->exists());

        $log = json_decode(DB::table('admin_activity_log')->where('action', 'lecture.update')->where('subject_id', $id)->value('after'), true);
        $this->assertSame([$add], $log['batches_added']);
    }

    public function test_an_edit_without_batches_is_refused_and_removes_nothing()
    {
        $b = $this->batch();
        $id = $this->lecture();
        DB::table('lecture_batches')->insert(['lecture_id' => $id, 'membershipe_id' => $b]);

        $this->post('/admin/update/lecture-sheet', $this->input(['id' => $id]))->assertSessionHasErrors('batch');
        $this->assertTrue(DB::table('lecture_batches')->where('lecture_id', $id)->where('membershipe_id', $b)->exists());
    }

    public function test_missing_youtube_ids_page_suggests_and_saves_only_empty_ones()
    {
        $empty = $this->lecture(['youtube_video_id' => '', 'video' => '<iframe width="560" height="315" src="https://www.youtube.com/embed/QWERTYUIOPA" title="YouTube video player"></iframe>']);
        $filled = $this->lecture();
        $html = $this->get('/admin/edit/lecturesheetupdate')->assertOk()->getContent();
        $this->assertContains('value="QWERTYUIOPA"', $html);
        $this->assertContains('without a YouTube id', $this->get('/admin/lecture-sheet')->getContent());

        $this->post('/admin/update/youtubevideoid', ['youtube_video_id' => [$empty => 'QWERTYUIOPA', $filled => 'ZZZZZZZZZZZ']])->assertSessionHas('success');
        $this->assertSame('QWERTYUIOPA', $this->row('lecture_sheets', $empty)->youtube_video_id);
        $this->assertSame('abcdefghijk', $this->row('lecture_sheets', $filled)->youtube_video_id);
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'lecture.youtube_id')->where('subject_id', $empty)->exists());
    }
}
