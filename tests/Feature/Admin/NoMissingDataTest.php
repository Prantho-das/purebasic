<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Lists must show every stored row, also when the exam or year is old. */
class NoMissingDataTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_results_of_deleted_exams_stay_listed()
    {
        $student = $this->student(['name' => 'Took Old Exam']);
        DB::table('modeltest_answers')->insert(['student_id' => $student, 'modeltest_id' => 98765432, 'point' => 5, 'status' => 1,
            'created_at' => '2021-10-11 10:00:00']);
        $res = $this->get('/admin/student/result')->assertOk();
        $this->assertSame(DB::table('modeltest_answers')->where('status', 1)->count(), $res->viewData('results')->total());
        $res->assertSee('Deleted exam #98765432');
    }

    public function test_renewal_history_offers_every_year_with_payments()
    {
        $student = $this->student();
        $batch = $this->batch();
        DB::table('batch_subscription_history')->insert(['student_id' => $student, 'batch_id' => $batch, 'paid' => 100, 'created_at' => '2021-03-01 10:00:00']);
        $res = $this->get('/admin/payment_history')->assertOk();
        $this->assertContains(2021, $res->viewData('years'));
        $this->assertContains((int) date('Y'), $res->viewData('years'));
        $res->assertSee('<option value="2021"', false);

        $this->post('/admin/payment_history/loadData', ['year' => 2021, 'batch_id' => $batch])->assertOk()
            ->assertViewHas('totalEnrolled', 1);
    }
}
