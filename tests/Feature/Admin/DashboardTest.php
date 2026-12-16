<?php

namespace Tests\Feature\Admin;

use App\Services\Admin\DashboardStats;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Known fixture -> known numbers (ADMIN-DASHBOARD-DESIGN.md §7), and every tile equals the row
 * count of the list it links to. The test database starts empty; each test rolls back.
 */
class DashboardTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $now;
    private $batchA;
    private $batchB;

    protected function setUp()
    {
        parent::setUp();
        $this->now = Carbon::parse('2026-04-20 12:00:00');
        Carbon::setTestNow($this->now);
        $this->actingAs($this->admin());

        $this->batchA = $this->batch(['plan' => 'Batch A']);
        $this->batchB = $this->batch(['plan' => 'Batch B']);
        $s = $this->student(['name' => 'Fixture One']);
        $t = $this->student(['name' => 'Fixture Two', 'mobile' => '01711222333']);

        $at = function ($days) { return $this->now->copy()->subDays($days)->toDateTimeString(); };
        $ends = function ($days) { return $this->now->copy()->addDays($days)->toDateTimeString(); };

        // Pending: 2 recent (one 5 days old), 1 old.
        $this->enrolment($s, $this->batchA, ['enroll_status' => 0, 'created_at' => $at(1)]);
        $this->enrolment($t, $this->batchA, ['enroll_status' => 0, 'created_at' => $at(5)]);
        $this->enrolment($s, $this->batchB, ['enroll_status' => 0, 'created_at' => $at(400)]);
        // Approved: active (one ending in 3 days, one in 60), one expired, one with no end date.
        $this->enrolment($s, $this->batchB, ['enroll_status' => 1, 'created_at' => $at(40), 'subscription_end' => $ends(3)]);
        $this->enrolment($t, $this->batchB, ['enroll_status' => 1, 'created_at' => $at(50), 'subscription_end' => $ends(60)]);
        $this->enrolment($t, $this->batchA, ['enroll_status' => 1, 'created_at' => $at(45), 'subscription_end' => $ends(-2)]);
        $this->enrolment($t, $this->batchA, ['enroll_status' => 1, 'created_at' => $at(300), 'subscription_end' => null]);
        // Rejected.
        $this->enrolment($s, $this->batchA, ['enroll_status' => 2, 'created_at' => $at(10)]);
    }

    protected function tearDown()
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_known_fixture_gives_known_numbers()
    {
        $sum = (new DashboardStats())->summary();

        $this->assertSame(2, $sum['pending']);
        $this->assertSame(1, $sum['pending_older']);
        $this->assertSame(5, $sum['pending_oldest_days']);
        $this->assertSame(2, $sum['active']);            // no end date and expired are not active
        $this->assertSame(2, $sum['active_students']);
        $this->assertSame(1, $sum['expiring']);
        $this->assertSame(3, $sum['new']);               // 1, 5 and 10 days ago
        $this->assertSame(3, $sum['new_previous']);      // 40, 45 and 50 days ago
    }

    public function test_each_tile_equals_the_row_count_of_its_list()
    {
        $stats = new DashboardStats();
        $sum = $stats->summary();
        $tiles = [
            'status=pending&age=recent' => $sum['pending'],
            'status=pending&age=older' => $sum['pending_older'],
            'status=active' => $sum['active'],
            'status=expiring' => $sum['expiring'],
            'status=&age=recent' => $sum['new'],
            'status=active&batch=' . $this->batchB => 2,
            'status=pending&age=recent&batch=' . $this->batchA => 2,
        ];
        foreach ($tiles as $query => $expected) {
            $items = $this->get('/admin/batch_student?' . $query)->assertOk()->viewData('items');
            $this->assertSame($expected, $items->total(), $query);
        }

        $byBatch = collect($stats->batches(true))->keyBy('id');
        $this->assertSame(['active' => 0, 'expiring' => 0, 'pending' => 2, 'new' => 3, 'approved' => 2],
            array_intersect_key($byBatch[$this->batchA], array_flip(['active', 'expiring', 'pending', 'new', 'approved'])));
        $this->assertSame(['active' => 2, 'expiring' => 1, 'pending' => 0, 'new' => 0, 'approved' => 2],
            array_intersect_key($byBatch[$this->batchB], array_flip(['active', 'expiring', 'pending', 'new', 'approved'])));
    }

    public function test_dashboard_page_shows_the_numbers_and_no_secrets()
    {
        $html = $this->get('/admin')->assertOk()->getContent();

        $this->assertContains('Waiting for approval', $html);
        $this->assertContains('oldest 5 d', $html);
        $this->assertContains('Batch A', $html);
        $this->assertNotContains('01711222333', $html);   // no phone numbers on the dashboard
        $this->assertNotContains('api_token', $html);
        $this->assertNotContains('৳', $html);            // money tiles stay off until the owner decides
    }

    public function test_enrolment_list_filters_by_student_and_defaults_to_pending()
    {
        $items = $this->get('/admin/batch_student?status=&q=' . urlencode('+880 1711-222'))->viewData('items');
        $this->assertSame(4, $items->total());

        $this->assertSame(3, $this->get('/admin/batch_student')->viewData('items')->total());
        $this->get('/admin/batch_student?status=nonsense&batch=abc')->assertOk();
    }

    public function test_old_filter_form_redirects_to_the_bookmarkable_list()
    {
        $this->post('/admin/batch_student/enroll', ['batch_id' => $this->batchA, 'enroll_id' => '1'])
            ->assertRedirect('/admin/batch_student?batch=' . $this->batchA . '&status=approved');
    }

    public function test_actions_return_to_the_filtered_list_they_came_from()
    {
        $id = $this->enrolment($this->student(), $this->batchA, ['enroll_status' => 0, 'created_at' => $this->now->toDateTimeString()]);
        $from = url('/admin/batch_student') . '?status=pending&batch=' . $this->batchA;

        $this->from($from)->post('/admin/enroll/approve/' . $id)->assertRedirect($from);
        $this->from('https://elsewhere.example/x')->post('/admin/enroll/deactivate/' . $id)->assertRedirect('/admin/batch_student');
    }

    public function test_courses_per_category_counts_every_card_and_links_to_the_filtered_list()
    {
        $cat = function ($name, $status) {
            return \DB::table('batch_categories')->insertGetId(['name' => $name, 'slug' => str_slug($name) . uniqid(), 'type' => 'online', 'status' => $status, 'created_at' => $this->now, 'updated_at' => $this->now]);
        };
        $card = function ($category, $shown, $status = 1) {
            \DB::table('batchpackages')->insert(['batch_id' => $this->batchA, 'title' => 'Card ' . uniqid(), 'status' => $status,
                'showing_status' => $shown, 'batch_category' => $category, 'created_at' => $this->now, 'updated_at' => $this->now]);
        };
        $skills = $cat('Skills', 1);
        $empty = $cat('Empty one', 1);
        $off = $cat('Old one', 0);
        $card($skills, 1); $card($skills, 1); $card($skills, 0);
        $card($skills, 1, 0);           // deleted card (status 0): not counted
        $card($off, 0);
        $card(987654, 1);               // its category no longer exists

        $rows = collect((new DashboardStats())->categories())->keyBy('name');

        $this->assertSame([3, 2, 1], [$rows['Skills']['total'], $rows['Skills']['shown'], $rows['Skills']['hidden']]);
        $this->assertSame(0, $rows['Empty one']['total']);
        $this->assertFalse($rows['Old one']['active']);
        $this->assertTrue($rows['Category #987654']['missing']);
        $this->assertSame('Skills', $rows->keys()->first(), 'largest category first');
        $this->assertSame('Category #987654', $rows->keys()->last(), 'missing categories last');

        $this->get('/admin')->assertOk()
            ->assertSee('Courses per category')
            ->assertSee(e(url('/admin/batchPackage') . '?category=' . $skills . '&shown=1'));

        // The linked list shows exactly the counted cards.
        $list = $this->get('/admin/batchPackage?category=' . $skills)->assertOk();
        $this->assertSame(3, $list->viewData('datas')->total());
        $this->assertSame(1, $this->get('/admin/batchPackage?category=' . $skills . '&shown=0')->viewData('datas')->total());
        $this->assertSame(1, $this->get('/admin/batchPackage?category=987654')->viewData('datas')->total());
    }
}
