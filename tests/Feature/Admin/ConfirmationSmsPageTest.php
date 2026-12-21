<?php

namespace Tests\Feature\Admin;

use App\Otp\Otp;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Enrolments → Confirmation SMS: to a batch, to ticked students, or to one. */
class ConfirmationSmsPageTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $batch;

    protected function setUp()
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00'));
        $this->actingAs($this->admin());
        $this->batch = $this->batch(['plan' => '68th Online Post Graduation Batch']);
        DB::table('batchpackages')->insert(['batch_id' => $this->batch, 'title' => 'x', 'fild_6' => 'https://chat.whatsapp.com/Grp68', 'status' => 1]);
    }

    protected function tearDown()
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function active($name, $mobile, array $student = [])
    {
        $s = $this->student($student + ['name' => $name, 'mobile' => $mobile, 'country' => 'Bangladesh']);
        return $this->enrolment($s, $this->batch, ['enroll_status' => 1, 'subscription_end' => '2027-03-01 23:59:59']);
    }

    private function sms()
    {
        return app(Otp::class)->sent;
    }

    public function test_page_lists_the_active_students_of_the_batch_with_a_preview()
    {
        $this->active('Zz Alpha', '01711111101');
        $this->active('Zz Beta', '01711111102');
        $this->enrolment($this->student(['name' => 'Zz Pending']), $this->batch);                       // not approved
        $this->enrolment($this->student(['name' => 'Zz Over']), $this->batch, ['enroll_status' => 1, 'subscription_end' => '2026-01-01 00:00:00']);

        $this->get('/admin/batch_student/confirmations')->assertOk()->assertSee('68th Online Post Graduation Batch');
        $this->get('/admin/batch_student/confirmations?batch=' . $this->batch)->assertOk()
            ->assertSee('Zz Alpha')->assertSee('Zz Beta')->assertDontSee('Zz Pending')->assertDontSee('Zz Over')
            ->assertSee('(PURE BASIC) Your subscription for 68th Online Post Graduation Batch is activated for next 69 days.')
            ->assertSee('https://chat.whatsapp.com/Grp68')->assertSee('Not sent yet');
    }

    public function test_bulk_round_sends_each_and_logs_it()
    {
        $a = $this->active('Zz Alpha', '01711111101');
        $b = $this->active('Zz Beta', '01711111102');
        $none = $this->active('Zz NoContact', '', ['email' => null]);

        $res = $this->postJson('/admin/batch_student/confirmations/send', ['ids' => [$a, $b, $none]])->assertOk()->json('results');
        $this->assertSame([true, true, false], array_column($res, 'ok'));
        $this->assertSame('No mobile number or e-mail.', $res[2]['error']);
        $this->assertSame(['01711111101', '01711111102'], array_column($this->sms(), 0));

        $this->assertSame(2, DB::table('enrolment_notices')->where('batch_id', $this->batch)->where('ok', 1)->count());
        $this->assertSame(990001, (int) DB::table('enrolment_notices')->where('enrolment_id', $a)->value('sent_by'));

        // The list now shows when it went
        $this->get('/admin/batch_student/confirmations?batch=' . $this->batch)->assertSee('22 Dec 2026, 10:00 AM');
    }

    public function test_bulk_round_is_limited_in_size()
    {
        $this->postJson('/admin/batch_student/confirmations/send', ['ids' => range(1, 11)])->assertStatus(422);
        $this->assertCount(0, $this->sms());
    }

    public function test_one_enrolment_can_be_sent_from_its_row()
    {
        $a = $this->active('Zz Alpha', '01711111101');
        $this->from('/admin/batch_student')->post('/admin/batch_student/' . $a . '/confirmation')
            ->assertRedirect('/admin/batch_student')->assertSessionHas('success', 'Confirmation SMS sent to the student.');
        $this->assertCount(1, $this->sms());

        $pending = $this->enrolment($this->student(), $this->batch);
        $this->post('/admin/batch_student/' . $pending . '/confirmation')->assertSessionHas('error', 'The confirmation was not sent. The enrolment is not approved.');
        $this->assertCount(1, $this->sms());

        $this->get('/admin/batch_student?status=')->assertSee(url('/admin/batch_student/' . $a . '/confirmation'));
    }

    public function test_a_refused_sms_is_logged_with_the_reason()
    {
        $a = $this->active('Zz Alpha', '01711111101');
        $this->app->instance(Otp::class, new class extends Otp {
            public function sendMessage($mobile, $message) { return '{"status":"FAILED","error_message":"Invalid Nonmasking SMS format"}'; }
        });
        $res = $this->postJson('/admin/batch_student/confirmations/send', ['ids' => [$a]])->json('results');
        $this->assertFalse($res[0]['ok']);
        $this->assertSame('SMS refused: Invalid Nonmasking SMS format', DB::table('enrolment_notices')->where('enrolment_id', $a)->value('error'));
        $this->get('/admin/batch_student/confirmations?batch=' . $this->batch)->assertSee('Failed');
    }
}
