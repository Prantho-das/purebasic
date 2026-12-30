<?php

namespace Tests\Feature\Admin;

use App\Support\LoginCode;
use App\Support\StudentPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Login code (OTP) after the password: on for everyone by default, off for everyone, a batch or a student. */
class LoginCodeTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        Mail::fake();
        foreach ([LoginCode::SETTING, LoginCode::BATCHES_SETTING] as $t) {
            DB::table('business_settings')->where('type', $t)->delete();
            Cache::forget('business_setting_' . $t);
        }
    }

    private function account(array $over = [])
    {
        return $this->student($over + ['email' => 'zz.login' . uniqid() . '@example.test', 'password' => StudentPassword::make('secret12'), 'otp_required' => 1]);
    }

    private function login($s)
    {
        return $this->post('/student/login', ['email' => DB::table('students')->where('id', $s)->value('email'), 'password' => 'secret12']);
    }

    public function test_by_default_the_password_is_followed_by_a_code()
    {
        $s = $this->account();
        $this->login($s)->assertRedirect('/student/otp/' . $s . '/login');
        $this->assertNotEmpty(DB::table('students')->where('id', $s)->value('otp'));
        $this->assertNull(session('api_token'));
    }

    public function test_a_student_with_the_code_turned_off_is_logged_in_by_the_password()
    {
        $s = $this->account(['otp_required' => 0]);
        $this->login($s)->assertRedirect('/home');
        $this->assertSame($s, (int) session('id'));
        $this->assertSame(DB::table('students')->where('id', $s)->value('api_token'), session('api_token'));
        $this->assertNull(DB::table('students')->where('id', $s)->value('otp'));
    }

    public function test_turned_off_for_everyone()
    {
        LoginCode::setEnabledForAll(false);
        $s = $this->account();
        $this->login($s)->assertRedirect('/home');
        $this->assertSame('Login codes are turned off for everyone.', LoginCode::reason(DB::table('students')->find($s)));
    }

    public function test_turned_off_for_a_batch_while_the_enrolment_runs()
    {
        $b = $this->batch(['plan' => 'Zz No-code batch']);
        LoginCode::setOffBatches([$b]);
        $running = $this->account();
        $this->enrolment($running, $b, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d', strtotime('+10 days'))]);
        $ended = $this->account();
        $this->enrolment($ended, $b, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d', strtotime('-1 day'))]);

        $this->assertSame('Turned off for students of Zz No-code batch.', LoginCode::reason(DB::table('students')->find($running)));
        $this->assertTrue(LoginCode::required(DB::table('students')->find($ended)));
        $this->login($running)->assertRedirect('/home');
    }

    public function test_an_empty_code_never_logs_in()
    {
        $s = $this->account(['otp' => null]);
        $this->post('/student/otp/verify/' . $s . '/login', ['otp' => '']);
        $this->assertNull(session('api_token'));
    }

    public function test_admin_page_lists_and_changes_the_settings()
    {
        $this->actingAs($this->admin());
        $off = $this->account(['name' => 'Zz Codeless student', 'otp_required' => 0]);
        $b = $this->batch(['plan' => 'Zz Code batch']);

        $this->get('/admin/login-code')->assertOk()->assertSee('Zz Codeless student')->assertSee('Zz Code batch');
        $this->post('/admin/login-code', ['batches_sent' => 1, 'batches' => [$b]])->assertSessionHas('success');
        $this->assertSame([$b], LoginCode::offBatches());
        $this->post('/admin/login-code', ['enabled' => '0'])->assertSessionHas('success');
        $this->assertFalse(LoginCode::enabledForAll());

        $this->post('/admin/enable/otpRequired/' . $off . '?back=login-code')->assertRedirect(route('admin.login-code'));
        $this->assertSame(1, (int) DB::table('students')->where('id', $off)->value('otp_required'));
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'student.login_code_on')->where('subject_id', $off)->exists());
    }
}
