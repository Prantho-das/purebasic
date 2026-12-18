<?php

namespace Tests\Feature\Payments;

use App\Support\StudentIntended;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Admin\AdminFixtures;
use Tests\TestCase;

/** A logged-out student who clicks Enroll is brought back to that enrolment after logging in. */
class EnrollAfterLoginTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    public function test_enroll_click_survives_the_login()
    {
        $batch = $this->batch(['plan' => 'Zz enroll batch']);
        $student = $this->student(['otp' => '4321']);

        $this->get('/student/batch/' . $batch . '/enroll')
            ->assertRedirect('/student/login')
            ->assertSessionHas(StudentIntended::KEY, '/student/batch/' . $batch . '/enroll');

        $this->post('/student/otp/verify/' . $student . '/login', ['otp' => '4321'])
            ->assertRedirect(url('/student/batch/' . $batch . '/enroll'))
            ->assertSessionMissing(StudentIntended::KEY);   // used once
        $this->assertSame($student, session('id'));
    }

    public function test_new_registration_also_returns_to_the_enroll_page()
    {
        $batch = $this->batch(['plan' => 'Zz enroll batch']);
        $student = $this->student(['otp' => '1111']);
        $this->withSession([StudentIntended::KEY => '/student/batch/' . $batch . '/enroll'])
            ->post('/student/otp/verify/' . $student . '/reg', ['otp' => '1111'])
            ->assertRedirect(url('/student/batch/' . $batch . '/enroll'));
    }

    public function test_plain_login_still_goes_home_and_bad_targets_are_ignored()
    {
        $student = $this->student(['otp' => '2222']);
        $this->post('/student/otp/verify/' . $student . '/login', ['otp' => '2222'])->assertRedirect(url('/home'));

        foreach (['//evil.example/x', 'https://evil.example/x', '/student/login', '/student/otp/1/login', '\\\\evil'] as $bad) {
            session()->forget(StudentIntended::KEY);
            StudentIntended::put($bad);
            $this->assertSame(url('/home'), StudentIntended::pull('/home'), $bad);
        }
    }

    public function test_only_page_views_are_remembered()
    {
        $this->post('/student/batch/1/enroll')->assertSessionMissing(StudentIntended::KEY);
        $this->getJson('/exam/user/1')->assertSessionMissing(StudentIntended::KEY);
    }
}
