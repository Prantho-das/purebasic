<?php

namespace App\Support;

use App\Http\Controllers\Admin\PhoneListController;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Offline classes: classes on a date at a venue, booked by the students of chosen courses.
 *
 * - Admin chooses the courses that have offline classes (COURSES_SETTING) and adds classes for them,
 *   each with its own seat limit (30 unless changed).
 * - A student may book while their enrolment in the class's course is approved and running.
 * - The seat limit is the only booking rule: a student books a class once, and when every seat
 *   is taken booking turns off by itself and students see "Seat limit full". A cancelled seat
 *   opens booking again.
 * - Booking takes the class row with a lock, so the last seat can never be given twice.
 * - The confirmation SMS carries a link to the booking pass (/offline-pass/{token}): venue,
 *   address, time, the student's ID and name. The link works without logging in.
 */
class OfflineClasses
{
    const COURSES_SETTING = 'offline_class_courses';    // JSON list of memberships.id
    const CANCEL_SETTING = 'offline_class_student_cancel';  // '1' students may cancel before the class day
    const SMS_SETTING = 'offline_class_sms';
    const DEFAULT_SEATS = 30;

    const FULL_TEXT = 'Seat limit full';

    const DEFAULT_SMS = "PURE BASIC: Seat booked for {course} offline class.\n{date}, {time}\n{venue}\nID: {id}\nPass: {link}";
    const SMS_TAGS = ['{name}', '{id}', '{course}', '{date}', '{time}', '{venue}', '{address}', '{link}'];

    public static function ready()
    {
        return Schema::hasTable('offline_classes') && Schema::hasTable('offline_bookings');
    }

    // ----- settings ----------------------------------------------------------------------------

    public static function courses()
    {
        $ids = get_business_setting(self::COURSES_SETTING, []);   // the helper already decodes JSON
        $ids = is_string($ids) ? json_decode($ids, true) : $ids;
        return array_values(array_unique(array_map('intval', is_array($ids) ? $ids : [])));
    }

    public static function studentsMayCancel()
    {
        return (string) get_business_setting(self::CANCEL_SETTING, '1') !== '0';
    }

    public static function smsTemplate()
    {
        $t = trim((string) get_business_setting(self::SMS_SETTING, ''));
        return $t !== '' ? $t : self::DEFAULT_SMS;
    }

    public static function saveSettings(array $courses, $cancel, $sms)
    {
        $courses = array_values(array_unique(array_filter(array_map('intval', $courses))));
        sort($courses);
        self::save(self::COURSES_SETTING, json_encode($courses));
        self::save(self::CANCEL_SETTING, $cancel ? '1' : '0');
        $sms = trim(str_replace("\r\n", "\n", (string) $sms));
        self::save(self::SMS_SETTING, $sms === self::DEFAULT_SMS ? '' : $sms);
    }

    private static function save($type, $value)
    {
        DB::table('business_settings')->updateOrInsert(['type' => $type], ['value' => $value, 'updated_at' => Carbon::now()]);
        Cache::forget('business_setting_' . $type);
    }

    // ----- classes -----------------------------------------------------------------------------

    /** Seats taken per class id. */
    public static function taken(array $classIds)
    {
        if (!$classIds) return [];
        return DB::table('offline_bookings')->whereIn('class_id', $classIds)->where('status', 'booked')
            ->select('class_id', DB::raw('COUNT(*) AS n'))->groupBy('class_id')->pluck('n', 'class_id')->map(function ($n) { return (int) $n; })->all();
    }

    /** When the class starts, as a Carbon. */
    public static function startsAt($class)
    {
        return Carbon::parse($class->class_date . ' ' . $class->start_time);
    }

    public static function timeText($class)
    {
        $t = Carbon::parse($class->start_time)->format('g:i A');
        return $class->end_time ? $t . ' - ' . Carbon::parse($class->end_time)->format('g:i A') : $t;
    }

    public static function dateText($class)
    {
        return Carbon::parse($class->class_date)->format('D, j M Y');
    }

    /** Courses (memberships.id) in which the student's enrolment is approved and running. */
    public static function runningCourses($studentId)
    {
        return DB::table('batch_students')->where('student_id', $studentId)->where('enroll_status', 1)
            ->where('subscription_end', '>=', Carbon::today()->toDateString())
            ->pluck('batch_id')->map(function ($id) { return (int) $id; })->unique()->values()->all();
    }

    /** Courses with offline classes that this student may book for. */
    public static function eligibleCourses($studentId)
    {
        return array_values(array_intersect(self::courses(), self::runningCourses($studentId)));
    }

    /** Classes the student can see: open-course classes from today on, in their eligible courses. */
    public static function upcomingFor($studentId)
    {
        $courses = self::eligibleCourses($studentId);
        if (!$courses || !self::ready()) return collect();
        return DB::table('offline_classes as c')->join('memberships as m', 'm.id', '=', 'c.batch_id')
            ->whereIn('c.batch_id', $courses)->where('c.class_date', '>=', Carbon::today()->toDateString())
            ->orderBy('c.class_date')->orderBy('c.start_time')->select('c.*', 'm.plan as course')->get();
    }

    // ----- booking -----------------------------------------------------------------------------

    /**
     * Why this student cannot book this class (a sentence for them), or null when they can.
     * $class must be the fresh row (inside the booking transaction it is the locked one).
     */
    public static function refusal($student, $class, $takenSeats)
    {
        if (!in_array((int) $class->batch_id, self::courses(), true)) {
            return 'This course has no offline classes now.';
        }
        if (!in_array((int) $class->batch_id, self::runningCourses($student->id), true)) {
            return 'Only students whose enrolment in this course is running can book.';
        }
        if (self::startsAt($class)->isPast()) {
            return 'This class has already started.';
        }
        $booked = DB::table('offline_bookings')->where('class_id', $class->id)->where('student_id', $student->id)->where('status', 'booked')->exists();
        if ($booked) {
            return 'You have already booked this class.';
        }
        if (self::isFull($class, $takenSeats)) {
            return self::fullText($class);
        }
        if (!(int) $class->is_open) {
            return 'Booking for this class is closed.';
        }
        return null;
    }

    /** Every seat taken: booking is off until a seat is cancelled. */
    public static function isFull($class, $takenSeats)
    {
        return $takenSeats >= (int) $class->seats;
    }

    public static function fullText($class)
    {
        return self::FULL_TEXT . ': ' . ((int) $class->seats === 1 ? 'the seat is' : 'all ' . (int) $class->seats . ' seats are') . ' booked, so booking is closed.';
    }

    /**
     * Book a seat. Returns ['booking' => row] or ['error' => sentence]. The SMS is sent after the
     * seat is saved; its result is stored on the booking (sms_status).
     */
    public static function book($student, $classId)
    {
        $result = DB::transaction(function () use ($student, $classId) {
            $class = DB::table('offline_classes')->where('id', (int) $classId)->lockForUpdate()->first();
            if (!$class) {
                return ['error' => 'This class no longer exists.'];
            }
            $taken = DB::table('offline_bookings')->where('class_id', $class->id)->where('status', 'booked')->count();
            if ($why = self::refusal($student, $class, $taken)) {
                return ['error' => $why];
            }
            $now = Carbon::now();
            $row = ['batch_id' => $class->batch_id, 'token' => Str::random(32), 'status' => 'booked', 'sms_status' => null,
                'sms_error' => null, 'cancelled_at' => null, 'cancelled_by' => null, 'updated_at' => $now];
            $old = DB::table('offline_bookings')->where('class_id', $class->id)->where('student_id', $student->id)->first();
            if ($old) {
                DB::table('offline_bookings')->where('id', $old->id)->update($row + ['created_at' => $now]);
                $id = $old->id;
            } else {
                $id = DB::table('offline_bookings')->insertGetId($row + ['class_id' => $class->id, 'student_id' => $student->id, 'created_at' => $now]);
            }
            return ['id' => $id];
        });
        if (isset($result['error'])) {
            return $result;
        }
        self::sendSms($result['id']);
        return ['booking' => DB::table('offline_bookings')->where('id', $result['id'])->first()];
    }

    public static function cancel($bookingId, $by)
    {
        return DB::table('offline_bookings')->where('id', (int) $bookingId)->where('status', 'booked')
            ->update(['status' => 'cancelled', 'cancelled_at' => Carbon::now(), 'cancelled_by' => $by, 'updated_at' => Carbon::now()]);
    }

    /** Can the student still cancel this booking themselves? */
    public static function studentCanCancel($class)
    {
        return self::studentsMayCancel() && Carbon::parse($class->class_date)->isFuture();
    }

    // ----- SMS and pass ------------------------------------------------------------------------

    public static function passUrl($booking)
    {
        return url('/offline-pass/' . $booking->token);
    }

    /** Everything about one booking: booking, class, course and student fields. */
    public static function details($bookingId)
    {
        return DB::table('offline_bookings as b')->join('offline_classes as c', 'c.id', '=', 'b.class_id')
            ->join('students as s', 's.id', '=', 'b.student_id')->leftJoin('memberships as m', 'm.id', '=', 'c.batch_id')
            ->where('b.id', (int) $bookingId)
            ->select('b.*', 'c.title', 'c.class_date', 'c.start_time', 'c.end_time', 'c.venue', 'c.address', 'c.map_link', 'c.note',
                'm.plan as course', 's.name', 's.student_id as sid', 's.mobile')
            ->first();
    }

    public static function studentIdText($d)
    {
        return trim((string) $d->sid) !== '' ? $d->sid : sprintf('%06d', $d->student_id);
    }

    public static function smsText($d)
    {
        return strtr(self::smsTemplate(), [
            '{name}' => trim((string) $d->name) ?: 'Student',
            '{id}' => self::studentIdText($d),
            '{course}' => trim((string) $d->course),
            '{date}' => self::dateText($d),
            '{time}' => self::timeText($d),
            '{venue}' => trim((string) $d->venue),
            '{address}' => trim((string) $d->address),
            '{link}' => self::passUrl($d),
        ]);
    }

    /** Send (or send again) the confirmation SMS of a booking. Returns null when sent, else why not. */
    public static function sendSms($bookingId)
    {
        $d = self::details($bookingId);
        if (!$d || $d->status !== 'booked') {
            return 'This booking is cancelled.';
        }
        $n = PhoneListController::clean($d->mobile);
        if (!PhoneListController::isBdMobile($n)) {
            $error = 'No valid mobile number on the account.';
        } else {
            $error = Sms::send($n, self::smsText($d));
        }
        DB::table('offline_bookings')->where('id', $d->id)->update([
            'sms_status' => $error === null ? 'sent' : 'failed', 'sms_error' => $error === null ? null : mb_substr($error, 0, 255), 'updated_at' => Carbon::now(),
        ]);
        return $error;
    }
}
