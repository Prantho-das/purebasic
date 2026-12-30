<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Premium lectures can't be watched through the free-lecture address or the app player without access. */
class LectureAccessTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $chapter;

    protected function setUp()
    {
        parent::setUp();
        $subject = DB::table('categories')->where('name', 'Anatomy')->value('id') ?: DB::table('categories')->insertGetId(['name' => 'Anatomy']);
        $this->chapter = DB::table('chapters')->insertGetId(['cat_id' => (string) $subject, 'subject' => '', 'name' => 'Zz Chapter', 'status' => 1]);
    }

    private function lecture($batch, $type)
    {
        $id = DB::table('lecture_sheets')->insertGetId(['batch_category' => 0, 'cp_id' => $this->chapter, 'title' => 'Zz ' . $type . ' lecture',
            'category' => 'Anatomy', 'member_type' => $type, 'video_id' => 1, 'status' => 1,
            'video' => '<iframe src="https://www.youtube.com/embed/' . ($type === 'free' ? 'freefreefre' : 'premiumprem') . '"></iframe>']);
        DB::table('lecture_batches')->insert(['lecture_id' => $id, 'membershipe_id' => $batch]);
        return $id;
    }

    private function as_student($s)
    {
        return $this->withSession(['id' => $s, 'api_token' => DB::table('students')->where('id', $s)->value('api_token')]);
    }

    public function test_free_lecture_address_plays_only_free_lectures()
    {
        $b = $this->batch();
        $free = $this->lecture($b, 'free');
        $premium = $this->lecture($b, 'premium');

        $this->get('/free_lectures/batch/' . $b . '/class/' . $free)->assertOk()->assertSee('freefreefre');
        $this->get('/free_lectures/batch/' . $b . '/class/' . $premium)->assertRedirect(route('lecture_video', [$b, $premium]));
        $this->get('/batch/' . $b . '/class/' . $premium)->assertRedirect('/student/login');   // and that page asks for a login
    }

    public function test_app_player_plays_premium_only_for_an_enrolled_logged_in_student()
    {
        $b = $this->batch();
        $free = $this->lecture($b, 'free');
        $premium = $this->lecture($b, 'premium');

        $this->get('/app/video/' . $free)->assertOk()->assertSee('freefreefre');
        $this->get('/app/video/' . $premium)->assertNotFound();

        $outsider = $this->student();
        $this->as_student($outsider)->get('/app/video/' . $premium)->assertNotFound();
    }

    public function test_app_player_for_the_enrolled_student_and_through_a_root_batch()
    {
        $b = $this->batch();
        $premium = $this->lecture($b, 'premium');
        $s = $this->student();
        $this->enrolment($s, $b, ['enroll_status' => 1]);
        $this->as_student($s)->get('/app/video/' . $premium)->assertOk()->assertSee('premiumprem');

        // a repeat batch that borrows the root batch's lectures
        $repeat = $this->batch(['plan' => 'Zz Repeat']);
        DB::table('batchpackages')->insert(['batch_id' => $repeat, 'title' => 'Zz Repeat', 'fild_7' => (string) $b, 'showing_status' => 0]);
        $r = $this->student();
        $this->enrolment($r, $repeat, ['enroll_status' => 1]);
        $this->as_student($r)->get('/app/video/' . $premium)->assertOk();
    }

    public function test_app_player_refuses_a_stale_session_or_pending_enrolment()
    {
        $b = $this->batch();
        $premium = $this->lecture($b, 'premium');
        $s = $this->student();
        $this->enrolment($s, $b, ['enroll_status' => 0]);
        $this->as_student($s)->get('/app/video/' . $premium)->assertNotFound();

        $t = $this->student();
        $this->enrolment($t, $b, ['enroll_status' => 1]);
        $this->withSession(['id' => $t, 'api_token' => 'old-token'])->get('/app/video/' . $premium)->assertNotFound();
    }
}
