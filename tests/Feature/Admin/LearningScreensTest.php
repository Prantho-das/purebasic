<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LearningScreensTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    private function subject($name)
    {
        return DB::table('categories')->insertGetId(['name' => $name, 'slug' => $name, 'status' => 1]);
    }

    private function chapter($subjectId, $name, array $over = [])
    {
        return DB::table('chapters')->insertGetId($over + ['cat_id' => $subjectId, 'subject' => '', 'name' => $name, 'status' => 1]);
    }

    private function lecture($subjectName, $chapterId, $title, array $over = [])
    {
        return DB::table('lecture_sheets')->insertGetId($over + ['batch_category' => 0, 'cp_id' => $chapterId, 'title' => $title,
                'category' => $subjectName, 'member_type' => 'premium', 'status' => 1]);
    }

    // ---------------------------------------------------------------- subjects

    public function test_subject_list_counts_chapters_and_lectures()
    {
        $s = $this->subject('Zz_Test_Subject');
        $ch = $this->chapter($s, 'Zz chapter');
        $this->lecture('Zz_Test_Subject', $ch, 'Zz lecture');
        $row = $this->get('/admin/all/subject')->assertOk()->viewData('subject')->firstWhere('id', $s);
        $this->assertSame(1, (int) $row->chapters);
        $this->assertSame(1, (int) $row->lectures);
    }

    public function test_subject_in_use_cannot_be_archived_or_renamed()
    {
        $s = $this->subject('Zz_Used');
        $this->chapter($s, 'Zz chapter');

        $this->post('/admin/delete/subject/' . $s)->assertSessionHas('error');
        $this->assertSame(1, (int) $this->row('categories', $s)->status);

        $this->post('/admin/update/subject', ['id' => $s, 'name' => 'Zz_Renamed', 'serial' => 4])->assertSessionHas('error');
        $this->assertSame('Zz_Used', $this->row('categories', $s)->name);

        // Order can still change.
        $this->post('/admin/update/subject', ['id' => $s, 'name' => 'Zz_Used', 'serial' => 4])->assertRedirect('/admin/all/subject');
        $this->assertSame(4.0, (float) $this->row('categories', $s)->serial);
    }

    public function test_unused_subject_archives_and_restores_without_deleting()
    {
        $s = $this->subject('Zz_Unused');
        $this->post('/admin/delete/subject/' . $s)->assertSessionHas('success');
        $this->assertSame(0, (int) $this->row('categories', $s)->status);
        $this->assertTrue($this->get('/admin/all/subject?tab=archived')->viewData('subject')->contains('id', $s));

        $this->post('/admin/restore/subject/' . $s)->assertSessionHas('success');
        $this->assertSame(1, (int) $this->row('categories', $s)->status);
        $this->assertSame(2, DB::table('admin_activity_log')->whereIn('action', ['subject.archive', 'subject.restore'])->count());
    }

    public function test_new_subject_gets_a_slug_and_duplicates_are_refused()
    {
        $this->post('/admin/upload/subject', ['name' => 'Zz_New'])->assertRedirect('/admin/all/subject');
        $this->assertSame('Zz_New', DB::table('categories')->where('name', 'Zz_New')->value('slug'));
        $this->post('/admin/upload/subject', ['name' => 'Zz_New'])->assertSessionHasErrors('name');
    }

    // ---------------------------------------------------------------- chapters

    public function test_chapter_list_filters_by_subject_and_shows_subject_name()
    {
        $s = $this->subject('Zz_Filter');
        $ch = $this->chapter($s, 'Zz only here');
        $this->chapter($this->subject('Zz_Other'), 'Zz elsewhere');
        $rows = $this->get('/admin/chapter/create?subject=' . $s)->assertOk()->viewData('chapters');
        $this->assertSame([$ch], $rows->pluck('id')->map('intval')->all());
        $this->assertSame('Zz_Filter', $rows[0]->subject_name);
    }

    public function test_chapter_add_edit_archive_restore()
    {
        $s = $this->subject('Zz_Ch');
        $this->post('/admin/chapter/create', ['cat_id' => $s, 'name' => 'Zz new chapter', 'serial' => 3])->assertSessionHas('success');
        $id = DB::table('chapters')->where('name', 'Zz new chapter')->value('id');
        $this->assertSame('Zz_Ch', $this->row('chapters', $id)->subject);

        $this->post('/admin/chapter/create', ['name' => 'No subject'])->assertSessionHasErrors('cat_id');

        $this->post('/admin/chapter/edit/' . $id, ['name' => 'Zz renamed', 'serial' => 5])->assertRedirect('/admin/chapter/create');
        $this->assertSame('Zz renamed', $this->row('chapters', $id)->name);

        $this->post('/admin/chapter/delete/' . $id)->assertSessionHas('success');
        $this->assertSame(0, (int) $this->row('chapters', $id)->status);
        $this->post('/admin/chapter/restore/' . $id)->assertSessionHas('success');
        $this->assertSame(1, (int) $this->row('chapters', $id)->status);
    }

    // ---------------------------------------------------------------- lectures

    public function test_lecture_list_filters()
    {
        $s = $this->subject('Zz_Lec');
        $ch = $this->chapter($s, 'Zz chapter');
        $inBatch = $this->lecture('Zz_Lec', $ch, 'Zz in batch');
        $noBatch = $this->lecture('Zz_Lec', $ch, 'Zz in no batch');
        $batch = $this->batch();
        DB::table('lecture_batches')->insert(['lecture_id' => $inBatch, 'membershipe_id' => $batch]);

        $ids = function ($url) {
            return $this->get($url)->assertOk()->viewData('allsheet')->pluck('id')->map('intval')->sort()->values()->all();
        };
        $this->assertSame([$inBatch, $noBatch], $ids('/admin/lecture-sheet?subject=Zz_Lec'));
        $this->assertSame([$inBatch], $ids('/admin/lecture-sheet?batch=' . $batch));
        $this->assertSame([$noBatch], $ids('/admin/lecture-sheet?subject=Zz_Lec&show=nobatch'));
        $this->assertSame([$inBatch, $noBatch], $ids('/admin/lecture-sheet?chapter=' . $ch));
        $this->assertSame([$inBatch], $ids('/admin/lecture-sheet?q=' . $inBatch));
        $this->assertSame([$noBatch], $ids('/admin/lecture-sheet?q=' . urlencode('no batch')));

        // Old POST form lands on the GET list.
        $this->post('/admin/lecture-sheet', ['name' => 'Zz', 'subject' => 'Zz_Lec'])
            ->assertRedirect(url('/admin/lecture-sheet') . '?q=Zz&subject=Zz_Lec');
    }

    public function test_lecture_archive_keeps_the_row_and_restores()
    {
        $id = $this->lecture('Zz_Lec', 0, 'Zz archive me');
        DB::table('lecture_batches')->insert(['lecture_id' => $id, 'membershipe_id' => $this->batch()]);

        $this->post('/admin/delete/lecture-sheet/' . $id)->assertSessionHas('success');
        $this->assertSame(0, (int) $this->row('lecture_sheets', $id)->status);
        $this->assertSame(1, DB::table('lecture_batches')->where('lecture_id', $id)->count());
        $this->assertTrue($this->get('/admin/lecture-sheet?tab=archived&q=' . $id)->viewData('allsheet')->contains('id', $id));

        $this->post('/admin/restore/lecture-sheet/' . $id)->assertSessionHas('success');
        $this->assertSame(1, (int) $this->row('lecture_sheets', $id)->status);
    }
}
