<?php

namespace App\Http\Controllers;

use App\Student;
use App\Support\OfflineClasses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Students book a seat in an offline class (/offline-classes), and the booking pass the
 * confirmation SMS links to (/offline-pass/{token}). Rules: App\Support\OfflineClasses.
 */
class OfflineBookingController extends Controller
{
    public function index()
    {
        $student = Student::findOrFail(Session::get('id'));
        $classes = OfflineClasses::upcomingFor($student->id);
        $taken = OfflineClasses::taken($classes->pluck('id')->all());
        $mine = OfflineClasses::ready()
            ? DB::table('offline_bookings as b')->join('offline_classes as c', 'c.id', '=', 'b.class_id')->leftJoin('memberships as m', 'm.id', '=', 'c.batch_id')
                ->where('b.student_id', $student->id)->where('b.status', 'booked')->where('c.class_date', '>=', now()->toDateString())
                ->orderBy('c.class_date')->orderBy('c.start_time')
                ->select('b.id', 'b.token', 'b.class_id', 'c.class_date', 'c.start_time', 'c.end_time', 'c.venue', 'c.title', 'm.plan as course')->get()
            : collect();
        $booked = $mine->pluck('class_id')->all();
        $classes = $classes->reject(function ($c) use ($booked) { return in_array($c->id, $booked); })->values();
        $reasons = [];
        foreach ($classes as $c) {
            $reasons[$c->id] = OfflineClasses::refusal($student, $c, $taken[$c->id] ?? 0);
        }
        return view('website.offline_classes', [
            'student' => $student, 'classes' => $classes, 'taken' => $taken, 'mine' => $mine, 'reasons' => $reasons,
            'eligible' => (bool) OfflineClasses::eligibleCourses($student->id),
        ]);
    }

    public function book($id)
    {
        abort_unless(OfflineClasses::ready(), 404);
        $student = Student::findOrFail(Session::get('id'));
        $result = OfflineClasses::book($student, $id);
        if (isset($result['error'])) {
            return redirect()->route('offline.index')->with('error', $result['error']);
        }
        $b = $result['booking'];
        $sms = $b->sms_status === 'sent' ? ' We have sent you an SMS with the details.' : ' We could not send the SMS, so keep this pass: you can open it from this page any time.';
        return redirect()->route('offline.pass', $b->token)->with('success', 'Your seat is booked.' . $sms);
    }

    public function cancel($id)
    {
        abort_unless(OfflineClasses::ready(), 404);
        $b = DB::table('offline_bookings')->where('id', (int) $id)->where('student_id', Session::get('id'))->where('status', 'booked')->first();
        abort_unless($b, 404);
        $class = DB::table('offline_classes')->where('id', $b->class_id)->first();
        if (!$class || !OfflineClasses::studentCanCancel($class)) {
            return redirect()->route('offline.index')->with('error', 'This booking can no longer be cancelled here. Please contact us.');
        }
        OfflineClasses::cancel($b->id, 'student');
        return redirect()->route('offline.index')->with('success', 'Your booking is cancelled and the seat is free for others.');
    }

    /** The booking pass: the class, the venue and who the seat is for. */
    public function pass($token)
    {
        abort_unless(OfflineClasses::ready(), 404);
        $id = DB::table('offline_bookings')->where('token', $token)->value('id');
        abort_unless($id, 404);
        $d = OfflineClasses::details($id);
        $own = (int) Session::get('id') === (int) $d->student_id;
        return response()->view('website.offline_pass', ['d' => $d, 'own' => $own])->header('X-Robots-Tag', 'noindex');
    }
}
