<?php

namespace Tests\Feature\Payments;

use App\Support\StudentNotices;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

/** The header bell: website notices and those of the student's active courses, unread count, mark all as read. */
class NoticeBellTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $s;
    private $mine;

    protected function setUp()
    {
        parent::setUp();
        DB::table('notices')->where('batch_id', 'public')->delete();   // rolled back after the test
        $this->s = $this->student(['name' => 'Zz Bell Student']);
        $active = $this->batch(['plan' => 'Zz Active batch']);
        $over = $this->batch(['plan' => 'Zz Over batch']);
        $this->enrolment($this->s, $active, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d H:i:s', strtotime('+30 days'))]);
        $this->enrolment($this->s, $over, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d H:i:s', strtotime('-1 day'))]);
        $notice = function ($batch, $name, $ago) {
            return DB::table('notices')->insertGetId(['batch_id' => (string) $batch, 'batch_name' => 'Zz Active batch', 'name' => $name,
                'notice' => '<p>Text of ' . $name . '</p>', 'link' => '/home', 'status' => 1,
                'created_at' => date('Y-m-d H:i:s', strtotime("-$ago hours")), 'updated_at' => date('Y-m-d H:i:s', strtotime("-$ago hours"))]);
        };
        $this->mine = [$notice($active, 'Zz Newest notice', 1), $notice($active, 'Zz Older notice', 5)];
        $notice($over, 'Zz Notice of an ended course', 2);
    }

    private function signedIn()
    {
        return $this->withSession(['id' => $this->s, 'api_token' => DB::table('students')->where('id', $this->s)->value('api_token')]);
    }

    public function test_summary_has_only_the_active_courses_notices_newest_first()
    {
        DB::table('notification_history')->insert(['user_id' => $this->s, 'notice_id' => $this->mine[1]]);
        $sum = StudentNotices::summary($this->s);
        $this->assertSame(['Zz Newest notice', 'Zz Older notice'], $sum['items']->pluck('title')->all());
        $this->assertSame([true, false], $sum['items']->pluck('unread')->all());
        $this->assertSame([1, 2], [$sum['unread'], $sum['total']]);
        $this->assertSame('Text of Zz Newest notice', $sum['items'][0]->excerpt);
    }

    public function test_header_shows_the_bell_to_a_signed_in_student_only()
    {
        $this->signedIn()->get('/payment_completed')->assertOk()
            ->assertSee('data-nb-btn')->assertSee('Notices, 2 unread')->assertSee('Zz Newest notice')
            ->assertSee(route('notice', $this->mine[0]))->assertDontSee('Zz Notice of an ended course');

        $this->flushSession();
        $this->get('/student/login')->assertOk()->assertDontSee('data-nb-btn');
    }

    public function test_mark_all_as_read()
    {
        $this->signedIn()->postJson('/notices/read-all')->assertOk()->assertJson(['marked' => 2, 'unread' => 0]);
        $this->assertSame(0, StudentNotices::summary($this->s)['unread']);
        // Again: nothing new, no duplicate rows
        $this->signedIn()->postJson('/notices/read-all')->assertJson(['marked' => 0]);
        $this->assertSame(2, DB::table('notification_history')->where('user_id', $this->s)->count());
        $this->signedIn()->get('/payment_completed')->assertSee('You’re all caught up')->assertDontSee('Mark all as read');
    }

    public function test_opening_a_notice_marks_it_read()
    {
        $this->signedIn()->get('/notice/' . $this->mine[0])->assertRedirect('/home');
        $this->assertSame(1, StudentNotices::summary($this->s)['unread']);
    }

    public function test_website_notices_reach_every_signed_in_student()
    {
        $id = DB::table('notices')->insertGetId(['batch_id' => 'public', 'batch_name' => null, 'name' => 'Zz Website notice',
            'notice' => 'For everyone', 'link' => null, 'status' => 1, 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')]);

        $sum = StudentNotices::summary($this->s);
        $this->assertSame([3, 3], [$sum['unread'], $sum['total']]);
        $this->assertSame(['Zz Website notice', 'Everyone'], [$sum['items'][0]->title, $sum['items'][0]->course]);

        // A student with no course sees it too
        $other = $this->student(['name' => 'Zz No course']);
        $this->assertSame(['Zz Website notice'], StudentNotices::summary($other)['items']->pluck('title')->all());

        $this->signedIn()->get('/notices')->assertOk()->assertSee('Zz Website notice')->assertSee('id="notice-' . $id . '"');

        // No link: opening it marks it read and shows it on the Notices page
        $this->signedIn()->get('/notice/' . $id)->assertRedirect(route('notices') . '#notice-' . $id);
        $this->assertSame(2, StudentNotices::summary($this->s)['unread']);
    }
}
