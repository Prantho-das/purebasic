<?php

namespace Tests\Feature\Admin;

use App\Otp\Otp;
use App\Support\OfflineClasses;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Offline classes: admin settings and classes, students book seats (limit, rule), SMS with the pass link. */
class OfflineClassesTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $course;

    protected function setUp()
    {
        parent::setUp();
        foreach ([OfflineClasses::COURSES_SETTING, OfflineClasses::CANCEL_SETTING, OfflineClasses::SMS_SETTING] as $t) {
            DB::table('business_settings')->where('type', $t)->delete();
            Cache::forget('business_setting_' . $t);
        }
        $this->course = $this->batch(['plan' => 'Zz Offline course']);
    }

    private function settings(array $over = [])
    {
        $this->actingAs($this->admin());
        return $this->post('/admin/offline-classes/settings', $over + ['courses' => [$this->course], 'student_cancel' => 1, 'sms' => OfflineClasses::DEFAULT_SMS]);
    }

    private function klass(array $over = [])
    {
        return DB::table('offline_classes')->insertGetId($over + ['batch_id' => $this->course, 'class_date' => date('Y-m-d', strtotime('+3 days')),
            'start_time' => '10:00:00', 'venue' => 'Zz Dhanmondi campus', 'address' => 'Zz House 1, Road 2', 'seats' => 30, 'is_open' => 1,
            'created_at' => now(), 'updated_at' => now()]);
    }

    private function enrolled($name, $mobile = '01711000009')
    {
        $s = $this->student(['name' => $name, 'mobile' => $mobile, 'student_id' => (string) rand(300000, 399999)]);
        $this->enrolment($s, $this->course, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d', strtotime('+60 days'))]);
        return $s;
    }

    private function as_student($s)
    {
        return $this->withSession(['id' => $s, 'api_token' => DB::table('students')->where('id', $s)->value('api_token')]);
    }

    public function test_admin_chooses_courses_and_adds_a_class_with_30_seats_by_default()
    {
        $this->settings()->assertSessionHas('success');
        $this->assertSame([$this->course], OfflineClasses::courses());
        $this->get('/admin/offline-classes')->assertOk()->assertSee('Zz Offline course');
        $this->get('/admin/offline-classes/create')->assertOk()->assertSee('value="30"', false);

        $date = date('Y-m-d', strtotime('+5 days'));
        $this->post('/admin/offline-classes', ['batch_id' => $this->course, 'class_date' => $date, 'start_time' => '15:30', 'end_time' => '17:00',
            'venue' => 'Zz Campus', 'address' => 'Zz Road 5', 'seats' => 30, 'is_open' => 1])->assertSessionHasNoErrors();
        $c = DB::table('offline_classes')->where('venue', 'Zz Campus')->first();
        $this->assertSame(30, (int) $c->seats);
        $this->assertSame('15:30:00', $c->start_time);
        $this->get('/admin/offline-classes')->assertSee('Zz Campus');

        // a course that has no offline classes, a past date, an end before the start
        $other = $this->batch(['plan' => 'Zz Other']);
        $this->post('/admin/offline-classes', ['batch_id' => $other, 'class_date' => $date, 'start_time' => '10:00', 'venue' => 'V', 'address' => 'A', 'seats' => 30])
            ->assertSessionHasErrors('batch_id');
        $this->post('/admin/offline-classes', ['batch_id' => $this->course, 'class_date' => date('Y-m-d', strtotime('-1 day')), 'start_time' => '10:00', 'venue' => 'V', 'address' => 'A', 'seats' => 30])
            ->assertSessionHasErrors('class_date');
        $this->post('/admin/offline-classes', ['batch_id' => $this->course, 'class_date' => $date, 'start_time' => '10:00', 'end_time' => '09:00', 'venue' => 'V', 'address' => 'A', 'seats' => 30])
            ->assertSessionHasErrors('end_time');
        // the SMS must keep the pass link
        $this->settings(['sms' => 'No link here'])->assertSessionHasErrors('sms');
    }

    public function test_a_student_books_gets_the_sms_and_opens_the_pass()
    {
        $this->settings();
        $c = $this->klass(['title' => 'Zz Anatomy revision']);
        $s = $this->enrolled('Zz Booker', '01711000009');
        $sid = DB::table('students')->where('id', $s)->value('student_id');

        $this->as_student($s)->get('/offline-classes')->assertOk()->assertSee('Zz Anatomy revision')->assertSee('30 of 30 seats left')->assertSee('Book my seat');
        $res = $this->as_student($s)->post('/offline-classes/' . $c . '/book');
        $b = DB::table('offline_bookings')->where('class_id', $c)->where('student_id', $s)->first();
        $res->assertRedirect(route('offline.pass', $b->token));
        $this->assertSame('booked', $b->status);
        $this->assertSame('sent', $b->sms_status);

        $sms = app(Otp::class)->sent;
        $this->assertCount(1, $sms);
        $this->assertSame('01711000009', $sms[0][0]);
        $this->assertStringContainsString('ID: ' . $sid, $sms[0][1]);
        $this->assertStringContainsString('Zz Dhanmondi campus', $sms[0][1]);
        $this->assertStringContainsString(url('/offline-pass/' . $b->token), $sms[0][1]);

        // the pass opens without logging in
        $this->get('/offline-pass/' . $b->token)->assertOk()->assertSee('Seat booked')->assertSee($sid)->assertSee('Zz House 1, Road 2')->assertSee('10:00 AM');
        $this->get('/offline-pass/' . str_repeat('x', 32))->assertNotFound();

        // twice is refused; the profile links the page
        $this->as_student($s)->post('/offline-classes/' . $c . '/book')->assertSessionHas('error', 'You have already booked this class.');
        $this->assertSame(1, DB::table('offline_bookings')->where('class_id', $c)->count());
    }

    public function test_the_seat_limit_holds()
    {
        $this->settings();
        $c = $this->klass(['seats' => 2]);
        foreach (['Zz One', 'Zz Two'] as $name) {
            $this->as_student($this->enrolled($name))->post('/offline-classes/' . $c . '/book');
        }
        $late = $this->enrolled('Zz Three');
        $this->as_student($late)->post('/offline-classes/' . $c . '/book')
            ->assertSessionHas('error', 'Seat limit full: all 2 seats are booked, so booking is closed.');
        $this->assertSame(2, DB::table('offline_bookings')->where('class_id', $c)->where('status', 'booked')->count());
        // the notice, and no booking button
        $this->as_student($late)->get('/offline-classes')->assertSee('Seat limit full')->assertSee('All 2 seats are booked. Booking is closed.')
            ->assertDontSee('Book my seat');
        $this->actingAs($this->admin());
        $this->get('/admin/offline-classes')->assertSee('Seat limit full')->assertSee('Booking off');
        $this->get('/admin/offline-classes/' . $c)->assertSee('Seat limit full · booking off');

        // a cancelled seat opens booking again
        $first = DB::table('offline_bookings')->where('class_id', $c)->value('id');
        $this->post('/admin/offline-classes/bookings/' . $first . '/cancel');
        $this->as_student($late)->post('/offline-classes/' . $c . '/book')->assertRedirect();
        $this->assertSame(2, DB::table('offline_bookings')->where('class_id', $c)->where('status', 'booked')->count());
    }

    public function test_only_running_students_of_the_chosen_courses_can_book()
    {
        $this->settings();
        $c = $this->klass();
        $outsider = $this->student(['name' => 'Zz Outsider']);
        $this->as_student($outsider)->get('/offline-classes')->assertOk()->assertSee('No offline classes for your courses');
        $this->as_student($outsider)->post('/offline-classes/' . $c . '/book')->assertSessionHas('error');

        $ended = $this->student(['name' => 'Zz Ended']);
        $this->enrolment($ended, $this->course, ['enroll_status' => 1, 'subscription_end' => date('Y-m-d', strtotime('-1 day'))]);
        $this->as_student($ended)->post('/offline-classes/' . $c . '/book')->assertSessionHas('error');
        $this->assertSame(0, DB::table('offline_bookings')->count());
    }

    public function test_the_booking_page_needs_a_login()
    {
        $this->get('/offline-classes')->assertRedirect('/student/login');
    }

    public function test_closed_class_cannot_be_booked()
    {
        $this->settings();
        $c = $this->klass(['is_open' => 0]);
        $this->as_student($this->enrolled('Zz Closed'))->post('/offline-classes/' . $c . '/book')->assertSessionHas('error', 'Booking for this class is closed.');
    }

    public function test_the_seat_limit_is_the_only_rule_so_a_student_may_book_several_classes()
    {
        $this->settings();
        $d1 = date('Y-m-d', strtotime('+3 days'));
        $a = $this->klass(['class_date' => $d1]);
        $sameDay = $this->klass(['class_date' => $d1, 'start_time' => '15:00:00']);
        $later = $this->klass(['class_date' => date('Y-m-d', strtotime('+6 days'))]);
        $s = $this->enrolled('Zz Several');
        foreach ([$a, $sameDay, $later] as $c) {
            $this->as_student($s)->post('/offline-classes/' . $c . '/book')->assertRedirect()->assertSessionMissing('error');
        }
        $this->assertSame(3, DB::table('offline_bookings')->where('student_id', $s)->where('status', 'booked')->count());
    }

    public function test_student_cancels_and_books_again_reusing_the_row_and_cancel_can_be_turned_off()
    {
        $this->settings();
        $c = $this->klass();
        $s = $this->enrolled('Zz Cancel');
        $this->as_student($s)->post('/offline-classes/' . $c . '/book');
        $b = DB::table('offline_bookings')->where('student_id', $s)->first();
        $this->as_student($s)->post('/offline-classes/booking/' . $b->id . '/cancel')->assertSessionHas('success');
        $this->get('/offline-pass/' . $b->token)->assertOk()->assertSee('Booking cancelled');

        $this->as_student($s)->post('/offline-classes/' . $c . '/book')->assertRedirect();
        $again = DB::table('offline_bookings')->where('student_id', $s)->get();
        $this->assertCount(1, $again);
        $this->assertNotSame($b->token, $again[0]->token);   // the old pass link no longer works
        $this->get('/offline-pass/' . $b->token)->assertNotFound();

        // another student can't cancel it
        $other = $this->enrolled('Zz Other');
        $this->as_student($other)->post('/offline-classes/booking/' . $again[0]->id . '/cancel')->assertNotFound();

        $this->settings(['student_cancel' => null]);
        $this->as_student($s)->post('/offline-classes/booking/' . $again[0]->id . '/cancel')->assertSessionHas('error');
        $this->assertSame('booked', DB::table('offline_bookings')->where('id', $again[0]->id)->value('status'));
    }

    public function test_admin_sees_bookings_cancels_resends_and_cannot_lower_seats_below_bookings()
    {
        $this->settings();
        $c = $this->klass(['seats' => 5]);
        $s = $this->enrolled('Zz Listed');
        $this->as_student($s)->post('/offline-classes/' . $c . '/book');
        $b = DB::table('offline_bookings')->where('student_id', $s)->first();

        $this->actingAs($this->admin());
        $this->get('/admin/offline-classes/' . $c)->assertOk()->assertSee('Zz Listed')->assertSee('1 / 5');
        $this->get('/admin/offline-classes/' . $c . '/edit')->assertOk();
        $this->post('/admin/offline-classes/bookings/' . $b->id . '/sms')->assertSessionHas('success');
        $this->assertCount(2, app(Otp::class)->sent);

        $this->post('/admin/offline-classes/' . $c, ['batch_id' => $this->course, 'class_date' => date('Y-m-d', strtotime('+3 days')), 'start_time' => '10:00',
            'venue' => 'Zz Dhanmondi campus', 'address' => 'Zz House 1', 'seats' => 0, 'is_open' => 1])->assertSessionHasErrors('seats');
        $this->post('/admin/offline-classes/' . $c . '/delete')->assertSessionHas('error');

        $this->post('/admin/offline-classes/bookings/' . $b->id . '/cancel')->assertSessionHas('success');
        $this->assertSame('admin', DB::table('offline_bookings')->where('id', $b->id)->value('cancelled_by'));
        $this->get('/admin/offline-classes/' . $c . '?show=cancelled')->assertSee('Zz Listed');
        $this->post('/admin/offline-classes/' . $c . '/delete')->assertRedirect(route('admin.offline-classes.index'));
        $this->assertFalse(DB::table('offline_classes')->where('id', $c)->exists());
    }

    public function test_profile_overview_links_the_booking_page()
    {
        $this->settings();
        $this->klass();
        $s = $this->enrolled('Zz Profile');
        $this->as_student($s)->get('/student/profile/' . $s)->assertOk()->assertSee(route('offline.index'))->assertSee('1 upcoming class');
    }
}
