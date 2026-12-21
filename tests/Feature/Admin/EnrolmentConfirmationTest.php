<?php

namespace Tests\Feature\Admin;

use App\Otp\Otp;
use App\Support\EnrolmentConfirmation;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The message a student gets when an enrolment becomes active. */
class EnrolmentConfirmationTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    const LINK = 'https://chat.whatsapp.com/TestGroup123';

    protected function setUp()
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-21 10:00:00'));
        $this->actingAs($this->admin());
    }

    protected function tearDown()
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sms()
    {
        return app(Otp::class)->sent;
    }

    /** A Bangladeshi student (SMS) and a batch with a WhatsApp group. */
    private function setUpBatch($link = self::LINK)
    {
        $s = $this->student(['country' => 'Bangladesh', 'mobile' => '01999999881']);
        $b = $this->batch(['plan' => '66th Online Post Graduation Batch']);
        DB::table('batchpackages')->insert(['batch_id' => $b, 'title' => 'x', 'fild_6' => $link, 'status' => 1]);
        return [$s, $b];
    }

    public function test_message_has_the_batch_the_days_and_the_group_link()
    {
        list($s, $b) = $this->setUpBatch();
        $e = $this->enrolment($s, $b, ['enroll_status' => 1, 'subscription_start' => '2026-12-21 00:00:00', 'subscription_end' => '2027-08-08 23:59:59']);

        $this->assertSame("(PURE BASIC) Your subscription for 66th Online Post Graduation Batch is activated for next 230 days. Join Whatsapp group for your batch\n" . self::LINK,
            EnrolmentConfirmation::message($this->row('batch_students', $e)));
    }

    public function test_message_without_group_link_or_end_date_and_none_when_over_or_not_approved()
    {
        list($s, $b) = $this->setUpBatch('null');
        $e = $this->enrolment($s, $b, ['enroll_status' => 1, 'subscription_end' => null]);
        $this->assertSame('(PURE BASIC) Your subscription for 66th Online Post Graduation Batch is activated.', EnrolmentConfirmation::message($this->row('batch_students', $e)));

        DB::table('batch_students')->where('id', $e)->update(['subscription_end' => '2026-12-22 23:59:59']);
        $this->assertSame('(PURE BASIC) Your subscription for 66th Online Post Graduation Batch is activated for next 1 day.', EnrolmentConfirmation::message($this->row('batch_students', $e)));

        DB::table('batch_students')->where('id', $e)->update(['subscription_end' => '2026-12-01 23:59:59']);
        $this->assertNull(EnrolmentConfirmation::message($this->row('batch_students', $e)));

        DB::table('batch_students')->where('id', $e)->update(['subscription_end' => '2027-01-01 23:59:59', 'enroll_status' => 0]);
        $this->assertNull(EnrolmentConfirmation::message($this->row('batch_students', $e)));
    }

    public function test_days_count_from_a_later_start_date()
    {
        list($s, $b) = $this->setUpBatch();
        $e = $this->enrolment($s, $b, ['enroll_status' => 1, 'subscription_start' => '2027-01-01 00:00:00', 'subscription_end' => '2027-01-31 23:59:59']);
        $this->assertSame(30, EnrolmentConfirmation::daysLeft($this->row('batch_students', $e)));
    }

    public function test_manual_enrolment_sends_the_sms_when_asked_and_approved()
    {
        list($s, $b) = $this->setUpBatch();
        $input = ['student' => $s, 'batch_id' => $b, 'start' => '2026-12-21', 'end' => '2027-08-08', 'payable' => 12000, 'due' => 0, 'enroll_status' => 1];

        $this->post('/admin/batch_student', $input + ['notify' => '1'])->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Student enrolled. Confirmation message sent to the student.');
        $this->assertCount(1, $this->sms());
        $this->assertSame('01999999881', $this->sms()[0][0]);
        $this->assertContains('activated for next 230 days', $this->sms()[0][1]);

        // Not asked, or pending: nothing is sent
        $b2 = $this->batch();
        $this->post('/admin/batch_student', ['batch_id' => $b2, 'notify' => '0'] + $input)->assertSessionHas('success', 'Student enrolled.');
        $b3 = $this->batch();
        $this->post('/admin/batch_student', ['batch_id' => $b3, 'enroll_status' => 0, 'end' => '', 'notify' => '1'] + $input)->assertSessionHas('success', 'Student enrolled.');
        $this->assertCount(1, $this->sms());
    }

    public function test_approving_a_pending_enrolment_sends_it_once()
    {
        list($s, $b) = $this->setUpBatch();
        $e = $this->enrolment($s, $b, ['subscription_end' => '2027-03-01 23:59:59']);

        $this->post('/admin/enroll/approve/' . $e)->assertSessionHas('success', 'Enrolment approved. Confirmation message sent to the student.');
        $this->post('/admin/enroll/activate/' . $e)->assertSessionHas('success', 'Enrolment activated.');
        $this->assertCount(1, $this->sms());
        $this->assertContains(self::LINK, $this->sms()[0][1]);
    }

    public function test_approving_a_payment_sends_the_confirmation_with_the_amount()
    {
        list($s, $b) = $this->setUpBatch();
        $this->enrolment($s, $b);
        $p = $this->payment($s, $b, ['amount' => 12000]);

        $this->post('/admin/payment/approval/' . $p)->assertRedirect('/admin/payment');
        $this->assertCount(1, $this->sms());
        $this->assertStringStartsWith('(PURE BASIC) Your payment of Tk 12,000 is approved. Your subscription for 66th Online Post Graduation Batch is activated for next 30 days.', $this->sms()[0][1]);
    }

    public function test_recording_a_payment_on_the_subscriptions_page_sends_it_when_ticked()
    {
        list($s, $b) = $this->setUpBatch();
        $this->enrolment($s, $b);

        $this->post('/admin/updateSubscription/user/' . $s . '/batch/' . $b, ['addition' => 60, 'paid' => 3000, 'notify' => '1'])
            ->assertSessionHas('success', 'Subscription updated. Confirmation message sent to the student.');
        $this->post('/admin/updateSubscription/user/' . $s . '/batch/' . $b, ['addition' => 10, 'notify' => '0'])
            ->assertSessionHas('success', 'Subscription updated.');
        $this->assertCount(1, $this->sms());
        $this->assertContains('for next 60 days', $this->sms()[0][1]);
    }

    public function test_sms_goes_to_bangladesh_which_is_the_default_country()
    {
        $sms = function ($country, $mobile) { return EnrolmentConfirmation::bySms((object) ['country' => $country, 'mobile' => $mobile]); };
        $this->assertTrue($sms('Bangladesh', '01743455691'));
        $this->assertTrue($sms(null, '01743455691'));
        $this->assertTrue($sms('', '+8801743455691'));
        $this->assertTrue($sms(null, '447700900123')); // no country: Bangladesh by default
        $this->assertFalse($sms('Others', '01743455691'));
        $this->assertFalse($sms('Bangladesh', ''));

        // An account without a country gets the SMS
        list(, $b) = $this->setUpBatch();
        $s = $this->student(['country' => null, 'mobile' => '01999999883']);
        $e = $this->enrolment($s, $b, ['enroll_status' => 1, 'subscription_end' => '2027-03-01 23:59:59']);
        $this->assertTrue(EnrolmentConfirmation::send($e));
        $this->assertSame('01999999883', $this->sms()[0][0]);
    }

    public function test_a_refused_or_failed_sms_is_reported()
    {
        list($s, $b) = $this->setUpBatch();
        $e = $this->enrolment($s, $b, ['enroll_status' => 1, 'subscription_end' => '2027-03-01 23:59:59']);
        foreach (['{"status":"FAILED","error_message":"Invalid sid"}', false] as $reply) {
            $this->app->instance(Otp::class, new class($reply) extends Otp {
                private $reply;
                public function __construct($reply) { $this->reply = $reply; }
                public function sendMessage($mobile, $message) { return $this->reply; }
            });
            $this->assertFalse(EnrolmentConfirmation::send($e));
        }
        $this->app->instance(Otp::class, new class extends Otp {
            public function sendMessage($mobile, $message) { return '{"status":"SUCCESS","status_code":200}'; }
        });
        $this->assertTrue(EnrolmentConfirmation::send($e));
    }

    public function test_student_outside_bangladesh_gets_an_email()
    {
        list(, $b) = $this->setUpBatch();
        $s = $this->student(['country' => 'Testland']);
        $e = $this->enrolment($s, $b, ['enroll_status' => 1, 'subscription_end' => '2027-03-01 23:59:59']);

        $this->assertTrue(EnrolmentConfirmation::send($e));
        $this->assertCount(0, $this->sms());
    }
}
