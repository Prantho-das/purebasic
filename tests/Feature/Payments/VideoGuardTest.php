<?php

namespace Tests\Feature\Payments;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

/** Lecture players carry the protection script: a watermark naming the student, pause on leaving, no save shortcuts. */
class VideoGuardTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    public function test_watermark_shows_only_the_student_id()
    {
        $s = $this->student(['name' => 'Zz Guard Student', 'mobile' => '01700000777', 'student_id' => '00Z777']);
        session(['id' => $s]);
        $html = view('partials.video_guard')->render();
        $this->assertContains('"ID 00Z777"', $html);
        $this->assertNotContains('Zz Guard Student', $html);
        $this->assertNotContains('01700000777', $html);

        // no student ID saved yet: the same 6-digit form as the profile
        $t = $this->student(['student_id' => null]);
        session(['id' => $t]);
        $html = view('partials.video_guard')->render();
        $this->assertContains('"ID ' . sprintf('%06d', $t) . '"', $html);
        $this->assertContains('vg-mark', $html);
        $this->assertContains('pauseVideo', $html);
        $this->assertContains('@media print', $html);
    }

    public function test_without_a_student_the_watermark_is_the_site()
    {
        session()->forget('id');
        $this->assertContains('"purebasic.com.bd"', view('partials.video_guard')->render());
    }

    public function test_every_lecture_player_page_includes_it()
    {
        foreach (['user/lecture_video', 'user/free_lectures_video', 'user/solve_class', 'user/watch_clinical_case',
                     'website/lecture_video', 'website/view_video', 'app/lecture_video'] as $view) {
            $this->assertContains("@include('partials.video_guard')", file_get_contents(resource_path('views/' . $view . '.blade.php')), $view);
        }
        $id = DB::table('lecture_sheets')->insertGetId(['batch_category' => 0, 'cp_id' => 0, 'title' => 'Zz Guard lecture', 'status' => 1, 'member_type' => 'free',
            'video' => '<iframe src="https://www.youtube.com/embed/abc123"></iframe>']);
        $this->get('/app/video/' . $id)->assertOk()->assertSee('vg-mark');
    }
}
