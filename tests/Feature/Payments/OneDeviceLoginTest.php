<?php

namespace Tests\Feature\Payments;

use App\Support\StudentDevice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

/** Device limit per student: the first devices are theirs, others are refused, admins block / allow / free. */
class OneDeviceLoginTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    const PHONE = 'PhoneA0000000000000000000000000000000000';
    const LAPTOP = 'LaptopB000000000000000000000000000000000';
    const TABLET = 'TabletC000000000000000000000000000000000';

    private $s;

    protected function setUp()
    {
        parent::setUp();
        Cache::forget('business_setting_' . StudentDevice::SETTING);
        StudentDevice::setEnabled(true);
        Cache::forget('business_setting_' . StudentDevice::LIMIT_SETTING);
        StudentDevice::setLimit(1);   // these tests check the mechanics with one slot; the limit of 2 is tested below
        $this->s = $this->student(['mobile' => '01700000501', 'country' => 'Bangladesh', 'otp' => '1234', 'password' => null]);
    }

    private function on($device)
    {
        $this->deviceKey = $device;
        return $this;
    }

    /** Enter the login code on a device. */
    private function verify($device)
    {
        DB::table('students')->where('id', $this->s)->update(['otp' => '1234']);
        return $this->on($device)->post('/student/otp/verify/' . $this->s . '/login', ['otp' => '1234']);
    }

    private function devices()
    {
        return DB::table('student_devices')->where('student_id', $this->s)->orderBy('id')->get();
    }

    /** A signed-in session on a device, as after a login. */
    private function signedIn($device)
    {
        return $this->on($device)->withSession(['id' => $this->s, 'api_token' => DB::table('students')->where('id', $this->s)->value('api_token')]);
    }

    public function test_first_device_becomes_the_students_and_another_is_refused()
    {
        $this->verify(self::PHONE)->assertRedirect('/home');
        $this->assertNotNull(DB::table('students')->where('id', $this->s)->value('api_token'));
        $this->assertSame(['allowed'], $this->devices()->pluck('status')->all());

        $token = DB::table('students')->where('id', $this->s)->value('api_token');
        $this->verify(self::LAPTOP)->assertRedirect('/student/login')
            ->assertSessionHas('error', 'Your account is already used on another device. One device is allowed per student. To use this device instead, contact us: WhatsApp +88 01638885050.');
        // No new login token: the phone stays signed in
        $this->assertSame($token, DB::table('students')->where('id', $this->s)->value('api_token'));
        $laptop = $this->devices()->last();
        $this->assertSame(['other', true], [$laptop->status, $laptop->last_refused_at !== null]);
    }

    public function test_a_refused_device_gets_no_login_code()
    {
        $this->verify(self::PHONE);
        $sms = count(app(\App\Otp\Otp::class)->sent);
        $this->on(self::LAPTOP)->get('/student/login/submit?email=01700000501')->assertRedirect('/student/login')->assertSessionHas('error');
        $this->assertCount($sms, app(\App\Otp\Otp::class)->sent);
    }

    public function test_asking_for_a_code_does_not_take_the_free_slot()
    {
        // Someone types the student's number on their laptop: the code is sent, but the slot stays free
        $this->on(self::LAPTOP)->get('/student/login/submit?email=01700000501')->assertRedirect('/student/otp/' . $this->s . '/login');
        $this->assertSame(0, DB::table('student_devices')->where('student_id', $this->s)->where('status', 'allowed')->count());
        $this->verify(self::PHONE)->assertRedirect('/home');
        $this->assertSame(self::PHONE, DB::table('student_devices')->where('student_id', $this->s)->where('status', 'allowed')->value('device_key'));
    }

    public function test_a_student_signed_in_before_the_rule_keeps_their_device()
    {
        DB::table('students')->where('id', $this->s)->update(['api_token' => 'tok-before']);
        $res = $this->signedIn(self::PHONE)->get('/student/profile/' . $this->s);
        $this->assertNotSame(url('/student/login'), $res->headers->get('Location'));
        $this->assertSame(['allowed'], $this->devices()->pluck('status')->all());
    }

    /** Regression: a signed-in browser's first requests without the cookie (often several at once) each made a key and refused the rest. */
    public function test_a_signed_in_browser_without_the_cookie_is_not_refused_but_gets_one()
    {
        $this->verify(self::PHONE);
        $before = $this->devices()->count();
        $token = DB::table('students')->where('id', $this->s)->value('api_token');
        $this->deviceKey = null;   // no cookie
        foreach ([1, 2, 3] as $i) {
            $res = $this->withSession(['id' => $this->s, 'api_token' => $token])->get('/student/profile/' . $this->s);
            $this->assertNotSame(url('/student/login'), $res->headers->get('Location'));
            $this->assertNotNull(collect($res->headers->getCookies())->first(function ($c) { return $c->getName() === StudentDevice::COOKIE; }));
        }
        $this->assertSame($before, $this->devices()->count());   // nothing registered, nothing refused
        // With the cookie it is checked as usual: the phone holds the slot, so this other browser is refused
        $this->signedIn(self::LAPTOP)->get('/student/profile/' . $this->s)->assertRedirect('/student/login');
    }

    public function test_device_cookie_is_shared_by_www_and_the_bare_domain()
    {
        $at = function ($url) { return StudentDevice::cookieDomain(\Illuminate\Http\Request::create($url)); };
        $this->assertSame('.purebasic.com.bd', $at('https://www.purebasic.com.bd/home'));
        $this->assertSame('.purebasic.com.bd', $at('http://purebasic.com.bd/'));
        $this->assertNull($at('http://127.0.0.1:8000/'));
        $this->assertNull($at('http://localhost/'));
    }

    public function test_blocking_the_device_signs_the_student_out_there()
    {
        $this->verify(self::PHONE);
        $phone = $this->devices()->first();
        $this->actingAs($this->admin())->post('/admin/student_info/' . $this->s . '/devices/' . $phone->id . '/block')->assertSessionHas('success');

        $this->signedIn(self::PHONE)->get('/student/profile/' . $this->s)->assertRedirect('/student/login')
            ->assertSessionHas('error', 'This device is blocked for your account. To sign in here, contact us: WhatsApp +88 01638885050.');
        // The slot is free: another device may sign in; the blocked one never
        $this->verify(self::LAPTOP)->assertRedirect('/home');
        $this->verify(self::PHONE)->assertRedirect('/student/login');

        // Unblocked: known again, but the laptop is the student's device now
        $this->actingAs($this->admin())->post('/admin/student_info/' . $this->s . '/devices/' . $phone->id . '/unblock');
        $this->assertSame('other', DB::table('student_devices')->where('id', $phone->id)->value('status'));
        $this->verify(self::PHONE)->assertRedirect('/student/login');
    }

    public function test_admin_can_switch_the_device_or_free_the_slot()
    {
        $this->verify(self::PHONE);
        $this->verify(self::LAPTOP);   // refused
        $laptop = $this->devices()->last();

        $this->actingAs($this->admin())->post('/admin/student_info/' . $this->s . '/devices/' . $laptop->id . '/allow')->assertSessionHas('success');
        $this->assertSame(['other', 'allowed'], $this->devices()->pluck('status')->all());
        $this->verify(self::LAPTOP)->assertRedirect('/home');
        $this->verify(self::PHONE)->assertRedirect('/student/login');

        // New phone: free the slot, the next device takes it
        $this->actingAs($this->admin())->post('/admin/student_info/' . $this->s . '/devices/release')->assertSessionHas('success');
        $this->verify('NewPhoneC0000000000000000000000000000000')->assertRedirect('/home');
        $this->assertSame('NewPhoneC0000000000000000000000000000000', DB::table('student_devices')->where('student_id', $this->s)->where('status', 'allowed')->value('device_key'));
        $this->assertSame(2, DB::table('admin_activity_log')->where('action', 'like', 'student.device_%')->count());
    }

    public function test_the_rule_can_be_turned_off()
    {
        $this->verify(self::PHONE);
        $this->actingAs($this->admin())->post('/admin/student-devices/setting', ['enabled' => '0'])->assertSessionHas('success');
        $this->assertFalse(StudentDevice::enabled());
        $this->verify(self::LAPTOP)->assertRedirect('/home');
    }

    public function test_admin_pages_show_devices_and_refused_attempts()
    {
        $this->verify(self::PHONE);
        $this->verify(self::LAPTOP);
        DB::table('student_devices')->where('device_key', self::LAPTOP)->update(['label' => 'Chrome on Windows']);
        DB::table('students')->where('id', $this->s)->update(['name' => 'Zz Device Student']);

        $this->actingAs($this->admin())->get('/admin/student-devices')->assertOk()
            ->assertSee('Device limit: 1 device')->assertSee('Zz Device Student')->assertSee('Chrome on Windows')->assertSee('Allow this device');
        $this->get('/admin/student_info/' . $this->s)->assertOk()->assertSee('Devices')->assertSee('Allow new devices')->assertSee('Refused');
    }

    public function test_two_devices_by_default_and_a_third_is_refused()
    {
        Cache::forget('business_setting_' . StudentDevice::LIMIT_SETTING);
        DB::table('business_settings')->where('type', StudentDevice::LIMIT_SETTING)->delete();
        $this->assertSame(2, StudentDevice::limit());

        $this->verify(self::PHONE)->assertRedirect('/home');
        $this->verify(self::LAPTOP)->assertRedirect('/home');
        $this->assertSame(['allowed', 'allowed'], $this->devices()->pluck('status')->all());
        $this->verify(self::TABLET)->assertRedirect('/student/login')->assertSessionHas('error',
            'Your account is already used on 2 devices. Up to 2 devices are allowed per student. To use this device instead, contact us: WhatsApp +88 01638885050.');
        // Both allowed devices keep working
        $this->signedIn(self::PHONE)->get('/student/profile/' . $this->s)->assertStatus(200);
        $this->signedIn(self::LAPTOP)->get('/student/profile/' . $this->s)->assertStatus(200);
    }

    public function test_allowing_a_third_device_signs_out_the_least_recently_used()
    {
        StudentDevice::setLimit(2);
        $this->verify(self::PHONE);
        $this->verify(self::LAPTOP);
        $this->verify(self::TABLET);   // refused
        DB::table('student_devices')->where('device_key', self::PHONE)->update(['last_seen_at' => now()->subDays(3), 'label' => 'Old phone']);
        $tablet = DB::table('student_devices')->where('device_key', self::TABLET)->first();

        $this->actingAs($this->admin())->post('/admin/student_info/' . $this->s . '/devices/' . $tablet->id . '/allow')
            ->assertSessionHas('success', $tablet->label . ' is now allowed for this student. To make room, Old phone was signed out.');
        $this->assertSame([self::LAPTOP, self::TABLET], DB::table('student_devices')->where('student_id', $this->s)->where('status', 'allowed')->orderBy('id')->pluck('device_key')->all());
    }

    public function test_admin_sets_the_limit()
    {
        $this->actingAs($this->admin())->post('/admin/student-devices/setting', ['limit' => 3])
            ->assertSessionHas('success', 'Each student can now sign in on up to 3 devices.');
        $this->assertSame(3, StudentDevice::limit());
        $this->post('/admin/student-devices/setting', ['limit' => 9])->assertSessionHasErrors('limit');
        $this->assertSame(3, StudentDevice::limit());
        $this->get('/admin/student-devices')->assertSee('Device limit: 3 devices');
    }

    public function test_device_labels()
    {
        $this->assertSame('Chrome on Android', StudentDevice::label('Mozilla/5.0 (Linux; Android 13; SM-A515F) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Mobile Safari/537.36'));
        $this->assertSame('Safari on iPhone', StudentDevice::label('Mozilla/5.0 (iPhone; CPU iPhone OS 17_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Mobile/15E148 Safari/604.1'));
        $this->assertSame('Edge on Windows', StudentDevice::label('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36 Edg/120.0'));
    }
}
