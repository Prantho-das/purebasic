<?php

namespace Tests\Feature\Admin;

use App\Services\Admin\CourseDocuments;
use App\Support\RichText;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CourseDocumentsTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    private function create($kind, array $extra = [])
    {
        $base = $kind === 'schedule' ? '/admin/schedules' : '/admin/course-content';
        $this->post($base, $extra + ['title' => 'Zz ' . $kind . ' ' . uniqid(), 'source' => 'blank'])->assertRedirect();
        return DB::table('course_documents')->where('kind', $kind)->orderBy('id', 'desc')->first();
    }

    private function week($n, $start, array $over = [])
    {
        $s = \Carbon\Carbon::parse($start);
        return $over + [
            'title' => 'Week ' . $n, 'starts_on' => $s->toDateString(), 'ends_on' => $s->copy()->addDays(6)->toDateString(),
            'live_on' => $s->toDateString(), 'exam_on' => $s->copy()->addDays(6)->toDateString(),
            'topics' => "Enamel\n- Dentin\n\n2. Pulp", 'videos' => '36', 'minutes' => '730',
        ];
    }

    public function test_schedule_is_built_saved_and_published()
    {
        $doc = $this->create('schedule');
        $this->assertSame(0, (int) $doc->status);
        $this->get('/admin/schedules/' . $doc->id . '/edit')->assertOk()->assertSee('Add week');

        $this->post('/admin/schedules/' . $doc->id, [
            'title' => $doc->title, 'heading' => 'Zz PG Batch Schedule', 'status' => '1',
            'intro' => '<p>Live classes at <b>9 pm</b></p><script>alert(1)</script>',
            'items' => [
                'a' => $this->week(1, '2026-04-23'),
                'b' => $this->week(2, '2026-04-30', ['body' => '<p onclick="x()">Bring <a href="javascript:alert(1)">notes</a></p>', 'link_url' => 'https://drive.google.com/drive/folders/abc123']),
                'c' => ['title' => '', 'topics' => '', 'starts_on' => ''],   // empty row: dropped
            ],
        ])->assertRedirect()->assertSessionHas('success');

        $doc = DB::table('course_documents')->find($doc->id);
        $this->assertSame(1, (int) $doc->status);
        $this->assertSame('<p>Live classes at <b>9 pm</b></p>', $doc->intro);
        $items = CourseDocuments::items($doc->id);
        $this->assertCount(2, $items);
        $this->assertSame("Enamel\nDentin\nPulp", $items[0]->topics);
        $this->assertSame(36, (int) $items[0]->videos);
        $this->assertNotContains('onclick', $items[1]->body);
        $this->assertNotContains('javascript', $items[1]->body);
        $this->assertNotNull(DB::table('admin_activity_log')->where('action', 'schedule.update')->where('subject_id', $doc->id)->first());

        // public page, logged out
        auth()->logout();
        $page = $this->get('/class-schedule/' . $doc->slug)->assertOk();
        $page->assertSee('Zz PG Batch Schedule')->assertSee('Week 1')->assertSee('23 Apr')->assertSee('Live class')
            ->assertSee('Recorded videos: 36')->assertSee('730+ min')->assertSee('Open the Google Drive folder')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_drafts_are_hidden_from_the_public_and_shown_to_admins()
    {
        $doc = $this->create('content');
        $this->get('/course-content/' . $doc->slug)->assertOk()->assertSee('Draft preview');
        auth()->logout();
        $this->get('/course-content/' . $doc->slug)->assertNotFound();
    }

    public function test_publishing_needs_content_and_bad_rows_are_refused_with_input_kept()
    {
        $doc = $this->create('schedule');
        $this->post('/admin/schedules/' . $doc->id, ['title' => $doc->title, 'status' => '1'])->assertSessionHasErrors('status');
        $this->post('/admin/schedules/' . $doc->id, ['title' => $doc->title, 'status' => '0', 'items' => [
            ['title' => 'Week 1', 'starts_on' => '2026-05-10', 'ends_on' => '2026-05-01'],
        ]])->assertSessionHasErrors('items.1');
        $this->post('/admin/schedules/' . $doc->id, ['title' => $doc->title, 'status' => '0', 'items' => [
            ['title' => 'Week 1', 'link_url' => 'drive.google.com/x'],
        ]])->assertSessionHasErrors('items.1');
        $this->assertCount(0, CourseDocuments::items($doc->id));
    }

    public function test_content_can_be_just_a_google_drive_link()
    {
        $doc = $this->create('content');
        $this->post('/admin/course-content/' . $doc->id, [
            'title' => $doc->title, 'status' => '1', 'drive_url' => 'https://drive.google.com/file/d/1N9-HC_UxDjynAGzy/view?usp=sharing',
        ])->assertSessionHas('success');
        auth()->logout();
        $this->get('/course-content/' . $doc->slug)->assertOk()
            ->assertSee('https://drive.google.com/file/d/1N9-HC_UxDjynAGzy/preview')
            ->assertSee('Open in Google Drive');
    }

    public function test_copy_moves_every_date_and_import_reads_the_old_schedule_page()
    {
        $src = $this->create('schedule');
        $this->post('/admin/schedules/' . $src->id, ['title' => $src->title, 'status' => '0', 'items' => [
            $this->week(1, '2026-04-23'), $this->week(2, '2026-04-30'),
        ]]);
        $copy = $this->create('schedule', ['source' => 'copy', 'copy_from' => $src->id, 'copy_start' => '2026-10-01']);
        $items = CourseDocuments::items($copy->id);
        $this->assertSame(['2026-10-01', '2026-10-07', '2026-10-08', '2026-10-14'],
            [$items[0]->starts_on, $items[0]->exam_on, $items[1]->starts_on, $items[1]->ends_on]);

        $html = '<header><h3>PURE BASIC Post Graduation Batch Schedule</h3></header>'
            . '<div class="week-card"><div class="week-header"><h2>Week 1 (23 Dec – 29 Dec)</h2><span>Live Class: 23 Dec | Exam: 29 Dec</span></div>'
            . '<ul><li>Tooth Development</li><li>Enamel</li></ul><p class="recorded">Recorded Videos: 36 | Duration: >730 min</p></div>'
            . '<div class="week-card"><div class="week-header"><h2>Week 2 (30 Dec – 5 Jan)</h2><span>Live Class: 30 Dec | Exam: 5 Jan</span></div>'
            . '<ul><li>Endocrine Physiology</li></ul><p class="recorded">Recorded Videos: 46 | Duration: >1500 min</p></div>';
        $imp = $this->create('schedule', ['source' => 'import', 'import_html' => $html, 'import_year' => '2026']);
        $this->assertSame('PURE BASIC Post Graduation Batch Schedule', $imp->heading);
        $items = CourseDocuments::items($imp->id);
        $this->assertCount(2, $items);
        $this->assertSame(['Week 1', '2026-12-23', '2026-12-29', "Tooth Development\nEnamel", 730], [$items[0]->title, $items[0]->starts_on, $items[0]->exam_on, $items[0]->topics, (int) $items[0]->minutes]);
        $this->assertSame(['2026-12-30', '2027-01-05'], [$items[1]->starts_on, $items[1]->ends_on]);   // year rolls over

        $this->post('/admin/schedules', ['title' => 'Zz bad import', 'source' => 'import', 'import_html' => '<p>nothing</p>', 'import_year' => '2026'])
            ->assertSessionHasErrors('import_html');
    }

    public function test_course_cards_link_to_a_published_page_and_block_deleting_it()
    {
        $doc = $this->create('schedule');
        $card = DB::table('batchpackages')->insertGetId(['title' => 'Zz 70th Batch', 'batch_id' => 990070, 'status' => 1, 'fild_5' => 'https://drive.google.com/file/d/OLD/view']);

        $this->post('/admin/schedules/' . $doc->id . '/cards', ['cards' => [$card]])->assertSessionHas('error');   // draft
        $this->post('/admin/schedules/' . $doc->id, ['title' => $doc->title, 'status' => '1', 'items' => [$this->week(1, '2026-04-23')]]);
        $this->post('/admin/schedules/' . $doc->id . '/cards', ['cards' => [$card]])->assertSessionHas('success');

        $url = DB::table('batchpackages')->where('id', $card)->value('fild_5');
        $this->assertSame(url('class-schedule/' . $doc->slug), $url);
        $log = DB::table('admin_activity_log')->where('action', 'course_card.class-schedule_link')->where('subject_id', $card)->first();
        $this->assertContains('OLD', $log->before);
        $this->assertSame([$card], CourseDocuments::cardsUsing(DB::table('course_documents')->find($doc->id))->pluck('id')->map('intval')->all());

        $this->post('/admin/schedules/' . $doc->id . '/delete')->assertSessionHas('error');
        DB::table('batchpackages')->where('id', $card)->update(['fild_5' => null]);
        $this->post('/admin/schedules/' . $doc->id . '/delete')->assertRedirect('/admin/schedules');
        $this->assertNull(DB::table('course_documents')->find($doc->id));
        $this->assertSame(0, DB::table('course_document_items')->where('document_id', $doc->id)->count());
        $this->assertContains('Week 1', DB::table('admin_activity_log')->where('action', 'schedule.delete')->value('before'));
    }

    public function test_lists_and_permissions()
    {
        $this->create('schedule');
        $this->get('/admin/schedules')->assertOk()->assertSee('Class schedules');
        $this->get('/admin/course-content')->assertOk();
        $this->get('/admin/schedules/create')->assertOk()->assertSee('Import a schedule page');
        $this->assertSame('schedules', \App\Support\AdminAccess::moduleFor('admin/schedules/5/edit'));
        $this->assertSame('course_content', \App\Support\AdminAccess::moduleFor('admin/course-content'));
    }

    public function test_rich_text_cleaner()
    {
        $this->assertNull(RichText::clean('<p><br></p>'));
        $this->assertSame('<p>a <b>b</b> c</p>', RichText::clean('<p style="x">a <b>b</b> <span>c</span></p>'));
        $this->assertSame('<h2>T</h2><p>x</p>', RichText::clean('<h1 class="z">T</h1><div>x</div><iframe src="//e"></iframe>'));
        $this->assertSame('<a href="https://x.test" target="_blank" rel="noopener noreferrer">l</a>', RichText::clean('<a href="https://x.test" onmouseover="e()">l</a>'));
        $this->assertSame('<a>l</a>', RichText::clean('<a href="javascript:alert(1)">l</a>'));
    }

    public function test_drive_links()
    {
        $this->assertSame('folder', CourseDocuments::driveType('https://drive.google.com/drive/folders/1abc'));
        $this->assertSame('https://drive.google.com/file/d/1N9-x/preview', CourseDocuments::driveEmbed('https://drive.google.com/file/d/1N9-x/view?usp=sharing'));
        $this->assertSame('https://docs.google.com/document/d/9z/preview', CourseDocuments::driveEmbed('https://docs.google.com/document/d/9z/edit'));
        $this->assertNull(CourseDocuments::driveEmbed('https://example.com/a.pdf'));
    }
}
