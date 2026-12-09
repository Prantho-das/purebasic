<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentProfileTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_profile_shows_enrolments_and_counts_money_on_approved_only()
    {
        $s = $this->student(['name' => 'Zz Profile Person']);
        $this->enrolment($s, $this->batch(['plan' => 'Zz Active Batch']), ['enroll_status' => 1, 'payable' => 5000, 'paid' => 3000,
            'subscription_start' => date('Y-m-d H:i:s', strtotime('-10 days')), 'subscription_end' => date('Y-m-d H:i:s', strtotime('+60 days'))]);
        $this->enrolment($s, $this->batch(['plan' => 'Zz Pending Batch']), ['enroll_status' => 0, 'payable' => 9000, 'paid' => 0]);
        $this->enrolment($s, $this->batch(['plan' => 'Zz Old Batch']), ['enroll_status' => 1, 'payable' => 2000, 'paid' => 2000,
            'subscription_start' => '0000-00-00 00:00:00', 'subscription_end' => '2023-01-01 00:00:00']);

        $res = $this->get('/admin/student_info/' . $s)->assertOk()
            ->assertSee('Zz Profile Person')->assertSee('Zz Active Batch')->assertSee('Zz Pending Batch')
            ->assertSee('until 1 Jan 2023')->assertDontSee('-0001');

        $this->assertSame(['payable' => 7000.0, 'paid' => 5000.0, 'due' => 2000.0], array_map('floatval', $res->viewData('money')));
        $this->assertSame(1, $res->viewData('activeCount'));
        $this->assertSame(1, $res->viewData('pendingCount'));
        $states = $res->viewData('enrolments')->pluck('state')->sort()->values()->all();
        $this->assertSame(['active', 'expired', 'pending'], $states);
    }

    public function test_student_without_name_or_history_still_renders()
    {
        $s = DB::table('students')->insertGetId(['mobile' => '01700000000', 'status' => 1, 'otp_required' => 0]);
        $this->get('/admin/student_info/' . $s)->assertOk()
            ->assertSee('Student #' . $s)->assertSee('Not enrolled in any batch')->assertSee('No exams taken yet');
    }

    public function test_unknown_student_is_404()
    {
        $this->get('/admin/student_info/999999999')->assertNotFound();
    }
}
