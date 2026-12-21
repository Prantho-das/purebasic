<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminAccess;
use App\Support\EnrolmentConfirmation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Send the enrolment confirmation (SMS, or e-mail outside Bangladesh) by hand: to a whole batch,
 * to the students ticked on the list, or to one enrolment. Every attempt is kept in enrolment_notices.
 */
class EnrolmentConfirmationController extends Controller
{
    /** Students per request when sending to many: the page sends them in rounds and shows progress. */
    const ROUND = 10;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $batches = DB::table('memberships')->select('id', 'plan')->orderBy('id', 'desc')->get();
        $now = Carbon::now()->toDateTimeString();
        // Active students per batch, for the batch list
        $counts = DB::table('batch_students')->where('enroll_status', 1)
            ->where(function ($q) use ($now) { $q->whereNull('subscription_end')->orWhere('subscription_end', '>', $now); })
            ->select('batch_id', DB::raw('COUNT(DISTINCT student_id) AS n'))->groupBy('batch_id')->pluck('n', 'batch_id');

        $batchId = ctype_digit((string) $request->query('batch')) ? (int) $request->query('batch') : null;
        $batch = $batchId ? $batches->firstWhere('id', $batchId) : null;
        $rows = collect();
        $preview = null;
        if ($batch) {
            $rows = $this->activeRows($batch->id, $now);
            $first = $rows->first();
            $preview = $first ? EnrolmentConfirmation::message($first->enrolment) : null;
        }

        return view('admin.batch_student.confirmations', [
            'batches' => $batches, 'counts' => $counts, 'batch' => $batch, 'rows' => $rows, 'preview' => $preview,
            'groupLink' => $batch ? EnrolmentConfirmation::groupLink($batch->id) : null,
            'cardId' => $batch ? DB::table('batchpackages')->where('batch_id', $batch->id)->orderBy('id', 'desc')->value('id') : null,
            'canSend' => AdminAccess::can(Auth::user(), 'enrolments.manage'),
            'round' => self::ROUND,
        ]);
    }

    /** The latest active enrolment of each student in the batch, with how the message goes and when it last went. */
    private function activeRows($batchId, $now)
    {
        $enrolments = DB::table('batch_students')->where('batch_id', $batchId)->where('enroll_status', 1)
            ->where(function ($q) use ($now) { $q->whereNull('subscription_end')->orWhere('subscription_end', '>', $now); })
            ->orderBy('id', 'desc')->get()->unique('student_id');
        $students = DB::table('students')->whereIn('id', $enrolments->pluck('student_id')->all())
            ->get(['id', 'name', 'mobile', 'email', 'country'])->keyBy('id');
        $last = EnrolmentConfirmation::lastSent($enrolments->pluck('id')->all());

        return $enrolments->map(function ($e) use ($students, $last) {
            $s = $students->get($e->student_id);
            return (object) [
                'enrolment' => $e, 'student' => $s,
                'channel' => $s ? EnrolmentConfirmation::channel($s) : null,
                'days' => EnrolmentConfirmation::daysLeft($e),
                'last' => $last[$e->id] ?? null,
            ];
        })->sortBy(function ($r) { return mb_strtolower(optional($r->student)->name ?: 'zzz'); })->values();
    }

    /** One round of the bulk send: ids[] (at most ROUND) → what happened to each, as JSON. */
    public function send(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|max:' . self::ROUND, 'ids.*' => 'integer']);
        $results = [];
        foreach (array_unique($data['ids']) as $id) {
            $r = EnrolmentConfirmation::attempt((int) $id);
            $results[] = ['id' => (int) $id, 'ok' => $r['ok'], 'error' => $r['error'], 'channel' => $r['channel'],
                'at' => Carbon::now()->format('j M Y, g:i A')];
        }
        return response()->json(['results' => $results]);
    }

    /** Send to one enrolment (button on the enrolment list and the student's subscriptions page). */
    public function sendOne($id)
    {
        $r = EnrolmentConfirmation::attempt((int) $id);
        $how = $r['channel'] === 'email' ? 'e-mail' : 'SMS';
        return back()->with($r['ok'] ? 'success' : 'error', $r['ok']
            ? 'Confirmation ' . $how . ' sent to the student.'
            : 'The confirmation was not sent. ' . $r['error']);
    }
}
