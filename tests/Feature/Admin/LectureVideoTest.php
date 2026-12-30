<?php

namespace Tests\Feature\Admin;

use App\Support\LectureVideo;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Uploaded lecture videos: upload in pieces, the shared player (file or YouTube), and the signed stream. */
class LectureVideoTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $chapter;
    private $made = [];

    protected function setUp()
    {
        parent::setUp();
        $subject = DB::table('categories')->where('name', 'Anatomy')->value('id') ?: DB::table('categories')->insertGetId(['name' => 'Anatomy']);
        $this->chapter = DB::table('chapters')->insertGetId(['cat_id' => (string) $subject, 'subject' => '', 'name' => 'Zz Chapter', 'status' => 1]);
    }

    protected function tearDown()
    {
        foreach ($this->made as $f) {
            @unlink(LectureVideo::dir() . DIRECTORY_SEPARATOR . $f);
        }
        foreach (glob(LectureVideo::tmpDir() . DIRECTORY_SEPARATOR . '*_zztest*.part') ?: [] as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function lecture(array $over = [])
    {
        return DB::table('lecture_sheets')->insertGetId($over + [
            'batch_category' => 0, 'cp_id' => $this->chapter, 'title' => 'Zz Video lecture', 'category' => 'Anatomy', 'member_type' => 'premium',
            'video_id' => 3, 'status' => 1, 'youtube_video_id' => 'abcdefghijk', 'video' => '<iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe>',
        ]);
    }

    /** A small file that starts like an MP4. */
    private function mp4Bytes($size = 3000)
    {
        return "\x00\x00\x00\x18ftypmp42" . str_repeat('v', $size - 12);
    }

    private function withFile($id, $bytes = null)
    {
        @mkdir(LectureVideo::dir(), 0775, true);
        $name = 'zztest' . uniqid() . '.mp4';
        file_put_contents(LectureVideo::dir() . DIRECTORY_SEPARATOR . $name, $bytes ?: $this->mp4Bytes());
        $this->made[] = $name;
        DB::table('lecture_sheets')->where('id', $id)->update(['video_file' => $name, 'video_file_size' => 3000, 'video_file_name' => 'class.mp4', 'video_uploaded_at' => now()]);
        return $name;
    }

    private function piece($bytes)
    {
        $tmp = tempnam(sys_get_temp_dir(), 'pc');
        file_put_contents($tmp, $bytes);
        return new UploadedFile($tmp, 'piece', 'application/octet-stream', null, true);
    }

    private function send($id, $upload, $offset, $size, $bytes, $name = 'Class 1.mp4')
    {
        return $this->post('/admin/lecture-sheet/' . $id . '/video',
            ['upload' => $upload, 'offset' => $offset, 'size' => $size, 'name' => $name, 'piece' => $this->piece($bytes)],
            ['Accept' => 'application/json']);
    }

    public function test_admin_uploads_in_pieces_resumes_from_the_server_offset_and_can_remove()
    {
        $this->actingAs($this->admin());
        $id = $this->lecture();
        $this->get('/admin/edit/lecture-sheet/' . $id)->assertOk()->assertSee('Choose video file')->assertSee('data-piece="', false);

        $file = $this->mp4Bytes(3000);
        $up = 'zztest' . str_repeat('a', 14);
        $this->send($id, $up, 0, 3000, substr($file, 0, 1000))->assertOk()->assertJson(['offset' => 1000]);
        // a piece sent again (lost answer): the server says where it is
        $this->send($id, $up, 0, 3000, substr($file, 0, 1000))->assertStatus(409)->assertJson(['offset' => 1000]);
        $this->send($id, $up, 1000, 3000, substr($file, 1000, 1000))->assertJson(['offset' => 2000]);
        $this->send($id, $up, 2000, 3000, substr($file, 2000))->assertOk()->assertJson(['done' => true, 'offset' => 3000]);

        $row = DB::table('lecture_sheets')->find($id);
        $this->made[] = $row->video_file;
        $this->assertRegExp('/^[A-Za-z0-9]{40}\.mp4$/', $row->video_file);
        $this->assertSame('Class 1.mp4', $row->video_file_name);
        $this->assertSame($file, file_get_contents(LectureVideo::path($row)));
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'lecture.video_upload')->where('subject_id', $id)->exists());
        $this->get('/admin/edit/lecture-sheet/' . $id)->assertSee('Class 1.mp4')->assertSee('Remove video');

        $this->post('/admin/lecture-sheet/' . $id . '/video/remove')->assertRedirect('/admin/edit/lecture-sheet/' . $id);
        $this->assertNull(DB::table('lecture_sheets')->where('id', $id)->value('video_file'));
        $this->assertFileNotExists(LectureVideo::path($row));
    }

    public function test_upload_refuses_other_files()
    {
        $this->actingAs($this->admin());
        $id = $this->lecture();
        $this->send($id, 'zztest' . str_repeat('b', 14), 0, 10, 'not video!', 'notes.pdf')->assertStatus(422);
        $this->send($id, 'zztest' . str_repeat('c', 14), 0, 20, str_repeat('x', 20), 'fake.mp4')->assertStatus(422)->assertJson(['error' => 'This file is not an MP4 or WebM video.']);
        $this->assertNull(DB::table('lecture_sheets')->where('id', $id)->value('video_file'));
        $this->send($id, 'zztest' . str_repeat('d', 14), 0, LectureVideo::MAX_BYTES + 1, 'x')->assertStatus(422);
    }

    public function test_stream_needs_the_signed_link_and_for_premium_a_login_and_serves_ranges()
    {
        $id = $this->lecture();
        $this->withFile($id);
        $sheet = DB::table('lecture_sheets')->find($id);
        $url = LectureVideo::streamUrl($sheet);

        $this->get('/lecture-video/' . $id)->assertStatus(403);              // no signature
        $this->get($url)->assertStatus(403);                                  // premium, nobody logged in
        $s = $this->student();
        $this->withSession(['id' => $s]);
        $res = $this->get($url);
        $res->assertOk();
        $this->assertSame('video/mp4', $res->headers->get('Content-Type'));
        $this->assertSame('bytes', $res->headers->get('Accept-Ranges'));
        $range = $this->call('GET', $url, [], [], [], ['HTTP_RANGE' => 'bytes=0-99']);
        $this->assertSame(206, $range->getStatusCode());
        $this->assertSame('100', $range->headers->get('Content-Length'));
    }

    public function test_free_lecture_stream_works_without_login_but_not_with_an_expired_link()
    {
        $id = $this->lecture(['member_type' => 'free']);
        $this->withFile($id);
        $this->get(LectureVideo::streamUrl(DB::table('lecture_sheets')->find($id)))->assertOk();
        $expired = \Illuminate\Support\Facades\URL::temporarySignedRoute('lecture.video', now()->subMinute(), ['id' => $id]);
        $this->get($expired)->assertStatus(403);
    }

    public function test_the_lecture_page_plays_the_uploaded_file_else_youtube()
    {
        $b = $this->batch(['plan' => 'Zz Video batch']);
        $s = $this->student();
        $this->enrolment($s, $b, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d', strtotime('+30 days'))]);
        $id = $this->lecture();
        DB::table('lecture_batches')->insert(['lecture_id' => $id, 'membershipe_id' => $b]);
        $page = function () use ($s, $b, $id) {
            return $this->withSession(['id' => $s, 'api_token' => DB::table('students')->where('id', $s)->value('api_token')])
                ->get('/batch/' . $b . '/class/' . $id)->assertOk();
        };

        $page()->assertSee('youtube.com/embed/abcdefghijk', false)->assertDontSee('<video', false);

        $this->withFile($id);
        $html = $page()->assertSee('<video id="player"', false)->assertSee('controlsList="nodownload"', false)->getContent();
        $this->assertRegExp('~<source src="[^"]*/lecture-video/' . $id . '\?expires=\d+&amp;signature=[a-f0-9]+" type="video/mp4">~', $html);
        $this->assertStringNotContainsString('youtube.com/embed/abcdefghijk', $html);
    }

    public function test_a_missing_file_falls_back_to_youtube()
    {
        $id = $this->lecture();
        DB::table('lecture_sheets')->where('id', $id)->update(['video_file' => 'gone' . uniqid() . '.mp4']);
        $sheet = DB::table('lecture_sheets')->find($id);
        $this->assertSame('youtube', LectureVideo::kind($sheet));
        $this->assertTrue(LectureVideo::has($sheet));
        $this->get(LectureVideo::streamUrl($sheet))->assertNotFound();
    }
}
