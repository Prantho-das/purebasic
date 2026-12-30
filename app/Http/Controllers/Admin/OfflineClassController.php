<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use App\Support\OfflineClasses;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admin → Courses → Offline classes: the courses that have them, the booking rule, the classes
 * (date, time, venue, seats) and who booked each one. Rules: App\Support\OfflineClasses.
 */
class OfflineClassController extends Controller
{
    public function index(Request $request)
    {
        if (!OfflineClasses::ready()) {
            return response()->view('admin.denied', ['need' => null, 'message' => 'Offline classes need the latest database migration (2026_12_30_000003). Run php artisan migrate on the server, then reload.'], 409);
        }
        $past = $request->input('show') === 'past';
        $today = Carbon::today()->toDateString();
        $classes = DB::table('offline_classes as c')->leftJoin('memberships as m', 'm.id', '=', 'c.batch_id')
            ->where('c.class_date', $past ? '<' : '>=', $today)
            ->orderBy('c.class_date', $past ? 'desc' : 'asc')->orderBy('c.start_time', $past ? 'desc' : 'asc')
            ->select('c.*', 'm.plan as course')->paginate(30)->appends($request->only('show'));
        $taken = OfflineClasses::taken($classes->pluck('id')->all());
        $counts = [
            'upcoming' => DB::table('offline_classes')->where('class_date', '>=', $today)->count(),
            'past' => DB::table('offline_classes')->where('class_date', '<', $today)->count(),
        ];
        return view('admin.offline_classes.index', [
            'classes' => $classes, 'taken' => $taken, 'past' => $past, 'counts' => $counts,
            'courses' => OfflineClasses::courses(), 'cancel' => OfflineClasses::studentsMayCancel(),
            'sms' => OfflineClasses::smsTemplate(), 'batches' => $this->batches(),
        ]);
    }

    public function settings(Request $request)
    {
        $request->validate([
            'courses' => 'nullable|array',
            'courses.*' => 'integer',
            'student_cancel' => 'nullable|in:1',
            'sms' => 'required|string|max:600',
        ], ['sms.required' => 'Write the confirmation SMS.']);
        if (strpos($request->input('sms'), '{link}') === false) {
            throw ValidationException::withMessages(['sms' => 'Keep {link} in the SMS: it is the student’s booking pass.']);
        }
        $courses = DB::table('memberships')->whereIn('id', (array) $request->input('courses', []))->pluck('id')->all();
        OfflineClasses::saveSettings($courses, (bool) $request->input('student_cancel'), $request->input('sms'));
        ActivityLog::record('offline_class.settings', 'business_settings', null, null,
            ['courses' => $courses, 'student_cancel' => (bool) $request->input('student_cancel')]);
        return redirect()->route('admin.offline-classes.index')->with('success', 'Offline class settings saved.');
    }

    public function create(Request $request)
    {
        abort_unless(OfflineClasses::ready(), 409);
        $from = $request->input('copy') ? DB::table('offline_classes')->where('id', (int) $request->input('copy'))->first() : null;
        $class = (object) [
            'id' => null, 'batch_id' => $from->batch_id ?? (OfflineClasses::courses()[0] ?? null), 'title' => $from->title ?? '',
            'class_date' => '', 'start_time' => $from->start_time ?? '10:00:00', 'end_time' => $from->end_time ?? null,
            'venue' => $from->venue ?? '', 'address' => $from->address ?? '', 'map_link' => $from->map_link ?? '',
            'seats' => $from->seats ?? OfflineClasses::DEFAULT_SEATS, 'note' => $from->note ?? '', 'is_open' => 1,
        ];
        return view('admin.offline_classes.form', ['class' => $class, 'courses' => $this->allowedCourses(null), 'taken' => 0]);
    }

    public function store(Request $request)
    {
        abort_unless(OfflineClasses::ready(), 409);
        $data = $this->validated($request, null, 0);
        $id = DB::table('offline_classes')->insertGetId($data + ['created_by' => Auth::id(), 'updated_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now()]);
        ActivityLog::record('offline_class.create', 'offline_classes', $id, null, $data);
        return redirect()->route('admin.offline-classes.index')->with('success', 'Class added. Students of the course can book it now' . ($data['is_open'] ? '.' : ' once you open booking.'));
    }

    public function edit($id)
    {
        $class = $this->find($id);
        $taken = OfflineClasses::taken([$class->id])[$class->id] ?? 0;
        return view('admin.offline_classes.form', ['class' => $class, 'courses' => $this->allowedCourses($class->batch_id), 'taken' => $taken]);
    }

    public function update(Request $request, $id)
    {
        $class = $this->find($id);
        $taken = OfflineClasses::taken([$class->id])[$class->id] ?? 0;
        $data = $this->validated($request, $class, $taken);
        DB::table('offline_classes')->where('id', $class->id)->update($data + ['updated_by' => Auth::id(), 'updated_at' => now()]);
        ActivityLog::record('offline_class.update', 'offline_classes', $class->id, (array) $class, $data);
        $note = $taken && ($data['class_date'] !== $class->class_date || substr($data['start_time'], 0, 5) !== substr($class->start_time, 0, 5) || $data['venue'] !== $class->venue || $data['address'] !== $class->address)
            ? ' ' . $taken . ' ' . str_plural('student', $taken) . ' already booked: their pass link shows the new details. Use “Send SMS again” on the bookings page to tell them.'
            : '';
        return redirect()->route('admin.offline-classes.show', $class->id)->with('success', 'Class saved.' . $note);
    }

    public function toggle($id)
    {
        $class = $this->find($id);
        DB::table('offline_classes')->where('id', $class->id)->update(['is_open' => (int) $class->is_open ? 0 : 1, 'updated_by' => Auth::id(), 'updated_at' => now()]);
        ActivityLog::record('offline_class.' . ((int) $class->is_open ? 'close' : 'open'), 'offline_classes', $class->id);
        return back()->with('success', (int) $class->is_open ? 'Booking closed. Students who booked keep their seats.' : 'Booking open.');
    }

    public function destroy($id)
    {
        $class = $this->find($id);
        $taken = OfflineClasses::taken([$class->id])[$class->id] ?? 0;
        if ($taken) {
            return back()->with('error', 'This class has ' . $taken . ' ' . str_plural('booking', $taken) . '. Close booking instead, or cancel the bookings first.');
        }
        DB::transaction(function () use ($class) {
            DB::table('offline_bookings')->where('class_id', $class->id)->delete();
            DB::table('offline_classes')->where('id', $class->id)->delete();
        });
        ActivityLog::record('offline_class.delete', 'offline_classes', $class->id, (array) $class);
        return redirect()->route('admin.offline-classes.index')->with('success', 'Class deleted.');
    }

    /** Who booked a class (also a printable attendance list). */
    public function show(Request $request, $id)
    {
        $class = $this->find($id);
        $class->course = DB::table('memberships')->where('id', $class->batch_id)->value('plan');
        $show = $request->input('show') === 'cancelled' ? 'cancelled' : 'booked';
        $bookings = DB::table('offline_bookings as b')->join('students as s', 's.id', '=', 'b.student_id')
            ->where('b.class_id', $class->id)->where('b.status', $show)
            ->orderBy($show === 'booked' ? 'b.created_at' : 'b.cancelled_at')->orderBy('b.id')
            ->select('b.*', 's.name', 's.student_id as sid', 's.mobile')->get();
        $cancelled = DB::table('offline_bookings')->where('class_id', $class->id)->where('status', 'cancelled')->count();
        $taken = OfflineClasses::taken([$class->id])[$class->id] ?? 0;
        return view('admin.offline_classes.show', compact('class', 'bookings', 'show', 'cancelled', 'taken'));
    }

    public function cancelBooking($id)
    {
        $b = $this->booking($id);
        OfflineClasses::cancel($b->id, 'admin');
        ActivityLog::record('offline_booking.cancel', 'offline_bookings', $b->id, null, ['class_id' => $b->class_id, 'student_id' => $b->student_id]);
        return back()->with('success', 'Booking cancelled; the seat is free again. The student is not sent an SMS about it.');
    }

    public function resendSms($id)
    {
        $b = $this->booking($id);
        $error = OfflineClasses::sendSms($b->id);
        ActivityLog::record('offline_booking.sms', 'offline_bookings', $b->id, null, ['ok' => $error === null]);
        return back()->with($error ? 'error' : 'success', $error ? 'SMS not sent. ' . $error : 'SMS sent again.');
    }

    // ----- helpers -----------------------------------------------------------------------------

    private function validated(Request $request, $class, $taken)
    {
        $request->validate([
            'batch_id' => 'required|integer',
            'title' => 'nullable|string|max:150',
            'class_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'venue' => 'required|string|max:150',
            'address' => 'required|string|max:500',
            'map_link' => 'nullable|url|max:500',
            'seats' => 'required|integer|min:1|max:1000',
            'note' => 'nullable|string|max:2000',
            'is_open' => 'nullable|in:1',
        ], [
            'end_time.after' => 'The end time must be after the start time.',
            'venue.required' => 'Name the venue, e.g. PURE BASIC Dhanmondi.',
            'map_link.url' => 'The map link must be a full link, e.g. https://maps.app.goo.gl/…',
        ]);
        $allowed = array_keys($this->allowedCourses($class->batch_id ?? null));
        if (!in_array((int) $request->input('batch_id'), $allowed, true)) {
            throw ValidationException::withMessages(['batch_id' => 'Choose one of the courses that have offline classes (set them on the Offline classes page).']);
        }
        if (!$class && $request->input('class_date') < Carbon::today()->toDateString()) {
            throw ValidationException::withMessages(['class_date' => 'The date has passed.']);
        }
        if ($taken && (int) $request->input('seats') < $taken) {
            throw ValidationException::withMessages(['seats' => $taken . ' seats are already booked: the limit can’t be lower.']);
        }
        if ($class && $taken && (int) $request->input('batch_id') !== (int) $class->batch_id) {
            throw ValidationException::withMessages(['batch_id' => 'Students have booked this class: its course can’t change.']);
        }
        return [
            'batch_id' => (int) $request->input('batch_id'),
            'title' => trim((string) $request->input('title')) ?: null,
            'class_date' => $request->input('class_date'),
            'start_time' => $request->input('start_time') . ':00',
            'end_time' => $request->input('end_time') ? $request->input('end_time') . ':00' : null,
            'venue' => trim($request->input('venue')),
            'address' => trim(str_replace("\r\n", "\n", $request->input('address'))),
            'map_link' => trim((string) $request->input('map_link')) ?: null,
            'seats' => (int) $request->input('seats'),
            'note' => trim((string) $request->input('note')) ?: null,
            'is_open' => $request->input('is_open') ? 1 : 0,
        ];
    }

    /** id => name of the courses a class can be for (the chosen courses, plus the class's own). */
    private function allowedCourses($keep)
    {
        $ids = OfflineClasses::courses();
        if ($keep) $ids[] = (int) $keep;
        return DB::table('memberships')->whereIn('id', $ids)->orderBy('plan')->pluck('plan', 'id')->all();
    }

    private function batches()
    {
        $today = Carbon::today()->toDateString();
        $running = DB::table('batch_students')->where('enroll_status', 1)->where('subscription_end', '>=', $today)
            ->select('batch_id', DB::raw('COUNT(DISTINCT student_id) AS n'))->groupBy('batch_id')->pluck('n', 'batch_id');
        return DB::table('memberships')->orderBy('status', 'desc')->orderBy('id', 'desc')->get(['id', 'plan', 'status'])
            ->each(function ($b) use ($running) { $b->running = (int) ($running[$b->id] ?? 0); });
    }

    private function find($id)
    {
        abort_unless(OfflineClasses::ready(), 409);
        $c = DB::table('offline_classes')->where('id', (int) $id)->first();
        abort_unless($c, 404);
        return $c;
    }

    private function booking($id)
    {
        abort_unless(OfflineClasses::ready(), 409);
        $b = DB::table('offline_bookings')->where('id', (int) $id)->first();
        abort_unless($b, 404);
        return $b;
    }
}
