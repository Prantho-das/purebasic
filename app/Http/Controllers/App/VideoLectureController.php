<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\LectureSheet;
use Illuminate\Support\Facades\DB;

/**
 * /app/video/{id}: one lecture's player for the app.
 *
 * A free lecture plays for anyone. A premium one only for a logged-in student (the same session
 * check as the website) whose approved enrolment is in a batch that has the lecture, directly or
 * through the root batch it borrows lectures from (course card fild_7), as on the lecture page.
 */
class VideoLectureController extends Controller
{
    public function playVideo($id)
    {
        $sheet = LectureSheet::where('id', (int) $id)->where('status', 1)->first();
        abort_unless($sheet, 404);
        if (strtolower((string) $sheet->member_type) !== 'free' && !$this->studentMayWatch($sheet->id)) {
            abort(404);
        }
        return view('app.lecture_video', compact('sheet'));
    }

    private function studentMayWatch($lectureId)
    {
        $studentId = session('id');
        $token = (string) session('api_token');
        if (!$studentId || $token === '') {
            return false;
        }
        $stored = (string) DB::table('students')->where('id', $studentId)->where('status', '!=', '0')->value('api_token');
        if ($stored === '' || !hash_equals($stored, $token)) {
            return false;
        }
        $batches = DB::table('batch_students')->where('student_id', $studentId)->where('enroll_status', 1)->pluck('batch_id')->map(function ($b) { return (int) $b; })->all();
        if (!$batches) {
            return false;
        }
        $roots = DB::table('batchpackages')->whereIn('batch_id', $batches)->pluck('fild_7')
            ->filter(function ($r) { return ctype_digit((string) $r); })->map(function ($r) { return (int) $r; })->all();
        return DB::table('lecture_batches')->where('lecture_id', $lectureId)->whereIn('membershipe_id', array_merge($batches, $roots))->exists();
    }
}
