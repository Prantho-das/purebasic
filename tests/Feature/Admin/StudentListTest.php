<?php

namespace Tests\Feature\Admin;

use App\Services\Admin\DashboardStats;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StudentListTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    private function total($query)
    {
        return $this->get('/admin/student_info?' . $query)->assertOk()->viewData('items')->total();
    }

    public function test_status_tabs_and_search()
    {
        $this->student(['name' => 'Listed Active']);
        $this->student(['name' => 'Listed Archived', 'status' => '0']);

        $this->assertSame(1, $this->total('status=active&q=Listed'));
        $this->assertSame(1, $this->total('status=archived&q=Listed'));
        $this->assertSame(2, $this->total('status=all&q=Listed'));
        $this->assertSame(1, $this->total('q=Listed'));                       // default: active
        $this->assertSame(0, $this->total('status=all&q=' . urlencode('_')));  // wildcards are literal
    }

    public function test_active_subscription_filter_matches_the_dashboard_count()
    {
        $now = Carbon::now();
        $a = $this->student(['name' => 'Sub Holder']);
        $b = $this->student(['name' => 'Sub Expired']);
        $batch = $this->batch();
        $this->enrolment($a, $batch, ['enroll_status' => 1, 'subscription_end' => $now->copy()->addDays(10)->toDateTimeString()]);
        $this->enrolment($a, $batch, ['enroll_status' => 1, 'subscription_end' => $now->copy()->addDays(90)->toDateTimeString()]);
        $this->enrolment($b, $batch, ['enroll_status' => 1, 'subscription_end' => $now->copy()->subDay()->toDateTimeString()]);

        $this->assertSame(1, $this->total('status=all&with=subscription'));
        $this->assertSame((new DashboardStats())->summary()['active_students'], $this->total('status=all&with=subscription'));

        $row = $this->get('/admin/student_info?status=all&q=Sub+Holder')->viewData('items')->first();
        $this->assertSame(2, (int) $row->active_subscriptions);
    }

    public function test_old_lookup_pages_and_forms_go_to_the_search()
    {
        foreach (['id', 'mobile', 'name'] as $by) {
            $this->get('/admin/student_info_by_' . $by)->assertRedirect('/admin/student_info');
        }
        $this->post('/admin/findUserByMobile', ['mobile' => '0171'])
            ->assertRedirect(route('admin.find-student', ['q' => '0171']));
        $this->post('/admin/findUserByName', ['name' => 'ab(c'])
            ->assertRedirect(route('admin.find-student', ['q' => 'ab(c']));
        $this->post('/admin/findUserById', ['id' => ''])->assertRedirect(route('admin.find-student'));
        $this->get(route('admin.find-student', ['q' => 'ab(c']))->assertOk();
        // The old handlers passed input to REGEXP; "ab(c" would have been a MySQL error.
        $this->get('/admin/student_info?status=all&q=' . urlencode('ab(c'))->assertOk();
    }
}
