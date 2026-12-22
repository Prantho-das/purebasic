<?php

namespace Tests\Feature\Payments;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

/**
 * Admin → Payments shows what approval does: the package the student paid for sets the access length,
 * a new website payment never overwrites an earlier (approved) one, and old overwritten rows are flagged.
 */
class ManualPaymentDataTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function package($batch, array $over = [])
    {
        return DB::table('batch_duration')->insertGetId($over + ['bd_batch_id' => (string) $batch, 'bd_duration' => 90, 'bd_fee' => 1500]);
    }

    public function test_approval_uses_the_package_length()
    {
        $this->actingAs($this->admin());
        $s = $this->student(); $b = $this->batch(['subscription_days' => 30]);
        $e = $this->enrolment($s, $b);
        $p = $this->payment($s, $b, ['sub_id' => $this->package($b, ['bd_duration' => 90])]);

        $this->get('/admin/payment')->assertSee('90-day package');
        $this->post('/admin/payment/approval/' . $p)->assertRedirect('/admin/payment');
        $this->assertSame(date('Y-m-d', strtotime('+90 day')), substr($this->row('batch_students', $e)->subscription_end, 0, 10));
    }

    public function test_approval_uses_a_fixed_package_end_date()
    {
        $this->actingAs($this->admin());
        $s = $this->student(); $b = $this->batch();
        $e = $this->enrolment($s, $b);
        $end = date('Y-m-d 23:59:59', strtotime('+200 day'));
        $p = $this->payment($s, $b, ['sub_id' => $this->package($b, ['subscription_end' => $end])]);

        $this->get('/admin/payment')->assertSee('Package until ' . date('j M Y', strtotime($end)));
        $this->post('/admin/payment/approval/' . $p);
        $this->assertSame($end, $this->row('batch_students', $e)->subscription_end);
    }

    public function test_a_package_of_another_batch_falls_back_to_the_batch_days()
    {
        $this->actingAs($this->admin());
        $s = $this->student(); $b = $this->batch(['subscription_days' => 30]); $other = $this->batch();
        $e = $this->enrolment($s, $b);
        $p = $this->payment($s, $b, ['sub_id' => $this->package($other, ['bd_duration' => 90])]);

        $this->post('/admin/payment/approval/' . $p);
        $this->assertSame(date('Y-m-d', strtotime('+30 day')), substr($this->row('batch_students', $e)->subscription_end, 0, 10));
    }

    public function test_a_new_website_payment_does_not_overwrite_an_approved_one()
    {
        $s = $this->student(); $b = $this->batch();
        $this->enrolment($s, $b);
        $old = $this->payment($s, $b, ['transaction' => 'OldTrx11111', 'amount' => 1000, 'is_approve' => 1, 'approved_at' => date('Y-m-d H:i:s', strtotime('-60 day'))]);

        $this->withSession(['id' => $s, 'api_token' => DB::table('students')->where('id', $s)->value('api_token')])
            ->post('/student/paidmember', ['id' => $s, 'batch_id' => $b, 'mar' => 'bkash', 'taka' => 1500, 'transaction' => 'NewTrx22222',
                'batch_duration_id' => $this->package($b)]);

        $rows = DB::table('paidmembers')->where('student_id', $s)->orderBy('id')->get();
        $this->assertCount(2, $rows);
        $this->assertSame(['OldTrx11111', 1, 1000.0], [$rows[0]->transaction, (int) $rows[0]->is_approve, (float) $rows[0]->amount]);
        $this->assertSame(['NewTrx22222', 0, 1500.0], [$rows[1]->transaction, (int) $rows[1]->is_approve, (float) $rows[1]->amount]);
        $this->assertSame($old, $rows[0]->id);
    }

    public function test_rows_overwritten_after_approval_are_flagged()
    {
        $this->actingAs($this->admin());
        $s = $this->student(); $b = $this->batch();
        $this->enrolment($s, $b);
        $this->payment($s, $b, ['transaction' => 'Fine1111111', 'is_approve' => 1, 'approved_at' => date('Y-m-d H:i:s', strtotime('+2 hour'))]);
        $this->get('/admin/payment?status=approved&q=Fine1111111')->assertSee('Fine1111111')->assertDontSee('Replaced after approval');

        $this->payment($s, $b, ['transaction' => 'Over2222222', 'is_approve' => 1, 'approved_at' => date('Y-m-d H:i:s', strtotime('-90 day'))]);
        $this->get('/admin/payment?status=approved&q=Over2222222')->assertSee('Replaced after approval, not checked');
    }
}
