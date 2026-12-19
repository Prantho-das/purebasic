<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Enrolling by hand and correcting an enrolment's dates, balance and transaction ID. */
class ManualEnrolmentTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    private function input(array $over = [])
    {
        return $over + ['start' => '2026-11-01', 'end' => '2027-01-31', 'payable' => 3000, 'due' => 1200,
            'reference' => ' Man7TRX001 ', 'enroll_status' => 1];
    }

    private function history($s)
    {
        return DB::table('batch_subscription_history')->where('student_id', $s)->get();
    }

    public function test_enrols_a_student_with_dates_balance_and_trxid()
    {
        $s = $this->student(); $b = $this->batch();
        $this->get('/admin/batch_student/create?student=' . $s)->assertOk()->assertSee('Fixture batch');

        $this->post('/admin/batch_student', $this->input(['student' => $s, 'batch_id' => $b, 'paid_on' => '2026-10-30']))
            ->assertSessionHasNoErrors()->assertRedirect('/admin/payment/user/' . $s);

        $e = DB::table('batch_students')->where('student_id', $s)->first();
        $this->assertSame('2026-11-01 00:00:00', $e->subscription_start);
        $this->assertSame('2027-01-31 23:59:59', $e->subscription_end);
        $this->assertEquals([3000, 1800, 1], [$e->payable, $e->paid, $e->enroll_status]);
        $this->assertSame('Man7TRX001', $e->reference);
        $h = $this->history($s);
        $this->assertCount(1, $h);
        $this->assertEquals(1800, $h[0]->paid);
        $this->assertSame('Man7TRX001', $h[0]->reference_id);
        $this->assertSame('2026-10-30', substr($h[0]->created_at, 0, 10));

        $this->get('/admin/payment/user/' . $s)->assertSee('Man7TRX001')->assertSee('Edit details');
        $this->get('/admin/batch_student?status=')->assertOk()->assertSee('Enrol a student');

        // a second enrolment in the same batch is refused
        $this->post('/admin/batch_student', $this->input(['student' => $s, 'batch_id' => $b, 'reference' => '']))->assertSessionHas('error');
        $this->assertSame(1, DB::table('batch_students')->where('student_id', $s)->count());
    }

    public function test_student_is_found_by_mobile_and_nothing_paid_adds_no_history()
    {
        $s = $this->student(['mobile' => '01999999873']); $b = $this->batch();
        $this->get('/admin/batch_student/create')->assertOk()->assertSee('Student ID or mobile');
        $this->post('/admin/batch_student', $this->input(['student' => '+8801999999873', 'batch_id' => $b, 'due' => 3000]))
            ->assertRedirect('/admin/payment/user/' . $s);
        $this->assertCount(0, $this->history($s));
        $this->post('/admin/batch_student', $this->input(['student' => '01999999874', 'batch_id' => $b]))->assertSessionHasErrors('student');
    }

    public function test_the_form_gets_the_course_durations_and_the_chosen_one_is_saved()
    {
        $s = $this->student(); $b = $this->batch(['subscription_days' => 45]); $other = $this->batch();
        $fallback = $this->get('/admin/batch_student/create')->assertOk()->getContent();
        $this->assertContains('"' . $b . '":[{"id":null,"days":45,', $fallback);

        $add = function ($batch, $end = null) {
            return DB::table('batch_duration')->insertGetId(['bd_batch_id' => $batch, 'bd_duration' => 230, 'bd_fee' => 7500, 'subscription_end' => $end]);
        };
        $mine = $add($b, '2026-12-24 23:59:59'); $theirs = $add($other);
        $this->get('/admin/batch_student/create')->assertOk()
            ->assertSee('"' . $b . '":[{"id":' . $mine . ',"days":230,"fee":7500,"info":"","end":"2026-12-24"}]');

        $in = ['student' => $s, 'batch_id' => $b];
        $this->post('/admin/batch_student', $this->input($in + ['bd_id' => $theirs]))->assertSessionHasErrors('bd_id');
        $this->post('/admin/batch_student', $this->input($in + ['bd_id' => $mine]))->assertSessionHasNoErrors();
        $this->assertSame($mine, (int) DB::table('batch_students')->where('student_id', $s)->value('bd_id'));
    }

    public function test_bad_details_are_refused()
    {
        $s = $this->student(); $b = $this->batch();
        $base = ['student' => $s, 'batch_id' => $b];
        $this->post('/admin/batch_student', $this->input($base + ['due' => 3001]))->assertSessionHasErrors('due');
        $this->post('/admin/batch_student', $this->input($base + ['end' => '2026-10-01']))->assertSessionHasErrors('end');
        $this->post('/admin/batch_student', $this->input($base + ['end' => '']))->assertSessionHasErrors('end');
        $this->assertSame(0, DB::table('batch_students')->where('student_id', $s)->count());
    }

    public function test_edit_changes_details_and_the_matching_history_line()
    {
        $s = $this->student(); $b = $this->batch();
        $e = $this->enrolment($s, $b, ['paid' => 3000, 'reference' => 'Old7TRX', 'enroll_status' => 1]);
        DB::table('batch_subscription_history')->insert(['student_id' => $s, 'batch_id' => $b, 'paid' => 3000, 'reference_id' => 'Old7TRX']);

        $this->get('/admin/batch_student/' . $e . '/edit')->assertOk()->assertSee('Old7TRX');
        $this->put('/admin/batch_student/' . $e, $this->input(['due' => 500, 'reference' => 'New7TRX']))
            ->assertRedirect('/admin/payment/user/' . $s);

        $row = $this->row('batch_students', $e);
        $this->assertEquals([3000, 2500], [$row->payable, $row->paid]);
        $this->assertSame('2026-11-01 00:00:00', $row->subscription_start);
        $this->assertSame('New7TRX', $row->reference);
        $this->assertSame(990001, (int) $row->updated_by);
        $h = $this->history($s);
        $this->assertCount(1, $h);
        $this->assertSame('New7TRX', $h[0]->reference_id);
    }

    public function test_saving_unchanged_details_keeps_times_and_overpaid_amount()
    {
        $s = $this->student(); $b = $this->batch();
        $e = $this->enrolment($s, $b, ['paid' => 3500, 'enroll_status' => 1,
            'subscription_start' => '2026-11-01 10:11:12', 'subscription_end' => '2027-01-31 10:11:12']);
        $before = $this->row('batch_students', $e);
        $this->put('/admin/batch_student/' . $e, $this->input(['due' => 0, 'reference' => '']))->assertSessionHasNoErrors();
        $this->assertEquals($before, $this->row('batch_students', $e));
    }

    public function test_a_used_or_waiting_trxid_is_refused()
    {
        $s = $this->student(); $b = $this->batch(); $other = $this->student();
        $e = $this->enrolment($s, $b);
        $this->payment($other, $b, ['transaction' => 'Used7A']);
        $this->enrolment($other, $b, ['reference' => 'Used7B']);
        DB::table('batch_subscription_history')->insert(['student_id' => $other, 'batch_id' => $b, 'reference_id' => 'Used7C']);
        $this->payment($s, $b, ['transaction' => 'Wait7D']);

        foreach (['used7a' => 'already used', 'used7b' => 'already used', 'used7c' => 'already used', 'wait7d' => 'waiting for approval'] as $trx => $why) {
            $this->put('/admin/batch_student/' . $e, $this->input(['reference' => $trx]));
            $this->assertContains($why, (string) session('error'), $trx);
            $this->assertNull($this->row('batch_students', $e)->reference);
            session()->forget('error');
        }
    }
}
