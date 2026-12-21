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

    // ---------------------------------------------------------------- edit

    private function form(array $over = [])
    {
        return $over + ['name' => 'Zz Edited', 'mobile' => '01711111111'];
    }

    public function test_edit_saves_fields_and_logs_without_the_password()
    {
        $s = $this->student(['name' => 'Zz Before', 'mobile' => '01700000001']);
        $this->get('/admin/updateProfile/user/' . $s)->assertOk()->assertSee('Edit profile');

        $this->post('/admin/updateProfile/user/' . $s, $this->form(['mobile' => '01700000001', 'BMDC' => 'A-123',
            'password' => 'secret12', 'password_confirmation' => 'secret12']))
            ->assertRedirect(route('admin.student', $s))->assertSessionHas('success');

        $row = $this->row('students', $s);
        $this->assertSame('Zz Edited', $row->name);
        $this->assertSame('A-123', $row->BMDC);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('secret12', $row->password));
        $log = DB::table('admin_activity_log')->where('action', 'student.update')->where('subject_id', $s)->first();
        $this->assertContains('Zz Before', $log->before);
        $this->assertNotContains($row->password, $log->after);
        $this->assertNotContains('secret12', $log->after);
    }

    public function test_edit_validates_password_and_sign_in_names()
    {
        $s = $this->student(['mobile' => '01700000002']);
        $this->student(['mobile' => '01799999999', 'email' => 'taken@example.test']);
        $before = $this->row('students', $s)->password;

        $this->post('/admin/updateProfile/user/' . $s, $this->form(['password' => 'secret12', 'password_confirmation' => 'other']))
            ->assertSessionHasErrors('password');
        $this->post('/admin/updateProfile/user/' . $s, $this->form(['mobile' => '01799999999']))->assertSessionHasErrors('mobile');
        $this->post('/admin/updateProfile/user/' . $s, $this->form(['email' => 'taken@example.test']))->assertSessionHasErrors('email');
        $this->post('/admin/updateProfile/user/' . $s, $this->form(['mobile' => 'abc']))->assertSessionHasErrors('mobile');
        $this->assertSame($before, $this->row('students', $s)->password);
        $this->assertSame('01700000002', $this->row('students', $s)->mobile);
    }

    public function test_country_is_bangladesh_by_default()
    {
        // A new row without a country (e.g. sign-in by mobile number) gets the column default
        $new = DB::table('students')->insertGetId(['mobile' => '01700000077', 'status' => '1']);
        $this->assertSame('Bangladesh', $this->row('students', $new)->country);

        // Saving the profile with the country left empty keeps Bangladesh
        $s = $this->student(['mobile' => '01700000078', 'country' => 'India']);
        $this->post('/admin/updateProfile/user/' . $s, $this->form(['mobile' => '01700000078', 'country' => '']))->assertSessionHasNoErrors();
        $this->assertSame('Bangladesh', $this->row('students', $s)->country);
    }

    public function test_an_existing_duplicate_mobile_does_not_block_other_edits()
    {
        $this->student(['mobile' => '01788888888']);
        $s = $this->student(['mobile' => '01788888888']);
        $this->post('/admin/updateProfile/user/' . $s, $this->form(['mobile' => '01788888888', 'name' => 'Zz Dup']))->assertSessionHasNoErrors();
        $this->assertSame('Zz Dup', $this->row('students', $s)->name);
        $this->get('/admin/updateProfile/user/999999999')->assertNotFound();
    }
}
