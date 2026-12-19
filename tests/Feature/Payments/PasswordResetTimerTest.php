<?php

namespace Tests\Feature\Payments;

use App\Otp\Otp;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

class PasswordResetTimerTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $sms;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        // Never call the real SMS service
        $this->sms = new class extends Otp {
            public $sent = 0;
            public function otp($data) { $this->sent++; }
        };
        $this->app->instance(Otp::class, $this->sms);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_a_new_code_can_only_be_asked_for_after_two_minutes()
    {
        Carbon::setTestNow($start = Carbon::now()->startOfSecond());
        $s = $this->student(['mobile' => '01999999871', 'status' => 1]);
        $page = '/student/reset_otp/' . $s . '/reset_password';
        $resend = '/student/reset_otp/' . $s . '/resend';

        $this->post('/student/reset_otp', ['email' => '01999999871'])->assertRedirect($page);
        $this->assertSame(1, $this->sms->sent);
        $this->get($page)->assertOk()->assertSee('<strong id="timer">2:00</strong>');

        // Refreshing, resending early or starting again sends nothing and does not restart the timer
        Carbon::setTestNow($start->copy()->addSeconds(55));
        DB::table('students')->where('id', $s)->update(['otp' => 1]);
        $this->get($page)->assertSee('<strong id="timer">1:05</strong>');
        $this->post($resend)->assertRedirect($page);
        $this->post('/student/reset_otp', ['email' => '01999999871'])->assertRedirect($page);
        $this->assertSame(1, $this->sms->sent);
        $this->assertEquals(1, DB::table('students')->where('id', $s)->value('otp'));

        Carbon::setTestNow($start->copy()->addSeconds(120));
        $this->get($page)->assertSee('var wait = 0;');
        $this->post($resend)->assertRedirect($page)->assertSessionHas('success');
        $this->assertSame(2, $this->sms->sent);
        $this->assertNotEquals(1, DB::table('students')->where('id', $s)->value('otp'));
        $this->get($page)->assertSee('<strong id="timer">2:00</strong>');

        $code = DB::table('students')->where('id', $s)->value('otp');
        $this->post('/student/' . $s . '/reset_pass_submit', [
            'otp' => $code, 'password' => 'newpass1', 'password_confirmation' => 'newpass1',
        ])->assertRedirect('/student/login');

        // The code is used up, so starting another reset sends a fresh one straight away
        $this->post('/student/reset_otp', ['email' => '01999999871'])->assertRedirect($page);
        $this->assertSame(3, $this->sms->sent);
    }

    public function test_a_code_cannot_be_triggered_without_starting_a_reset()
    {
        $s = $this->student(['mobile' => '01999999872', 'status' => 1]);
        $this->get('/student/reset_otp/' . $s . '/reset_password')->assertRedirect(route('reset_password'));
        $this->post('/student/reset_otp/' . $s . '/resend')->assertRedirect(route('reset_password'));
        $this->assertSame(0, $this->sms->sent);
    }
}
