<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use App\Support\Sms;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Admin → Students → Bulk SMS: one message to the students of chosen courses.
 *
 * Check first (who and how many), then send. A send is a campaign with one row per number;
 * the admin's browser sends it in small steps (sendNext), so a big send never times out and
 * can be continued if the page is closed. {name} and {id} are filled in for each student.
 */
class BulkSmsController extends Controller
{
    const WHO = [
        'running' => 'Enrolment approved and running',
        'enrolled' => 'Enrolment approved (running or ended)',
        'pending' => 'Enrolment waiting for approval',
    ];
    const STEP = 25;          // messages per step
    const MAX_LENGTH = 1000;

    public function index(Request $request)
    {
        if (!Schema::hasTable('sms_campaigns')) {
            return response()->view('admin.denied', ['need' => null, 'message' => 'Bulk SMS needs the latest database migration (2026_12_30_000002). Run php artisan migrate on the server, then reload.'], 409);
        }
        $batches = $this->batches();
        $campaigns = DB::table('sms_campaigns as c')->leftJoin('users as u', 'u.id', '=', 'c.created_by')
            ->select('c.*', 'u.name as by_name')->orderBy('c.id', 'desc')->limit(20)->get();
        return view('admin.bulk_sms.index', ['batches' => $batches, 'campaigns' => $campaigns, 'who' => self::WHO, 'preview' => null]);
    }

    /** Who would get it: counts and a sample, nothing sent. */
    public function preview(Request $request)
    {
        $f = $this->filters($request);
        $rows = $this->recipients($f);
        $sample = $rows->first();
        return view('admin.bulk_sms.index', [
            'batches' => $this->batches(),
            'campaigns' => DB::table('sms_campaigns as c')->leftJoin('users as u', 'u.id', '=', 'c.created_by')->select('c.*', 'u.name as by_name')->orderBy('c.id', 'desc')->limit(20)->get(),
            'who' => self::WHO,
            'preview' => [
                'count' => $rows->count(),
                'skipped' => $this->lastSkipped,
                'parts' => Sms::parts($sample ? $this->fill($f['message'], $sample) : $f['message']),
                'sample' => $sample ? $this->fill($f['message'], $sample) : $f['message'],
                'sampleName' => $sample ? $sample->name : null,
            ],
        ]);
    }

    /** One message to one number, to see how it looks on a phone. */
    public function test(Request $request)
    {
        $request->validate(['message' => 'required|string|max:' . self::MAX_LENGTH, 'test_number' => 'required|string|max:20']);
        $n = PhoneListController::clean($request->input('test_number'));
        if (!PhoneListController::isBdMobile($n)) {
            throw ValidationException::withMessages(['test_number' => 'Give a Bangladesh mobile number, e.g. 01712345678.']);
        }
        $text = $this->fill(trim($request->input('message')), (object) ['name' => 'Student', 'id' => 0, 'student_id' => '000000']);
        $error = Sms::send($n, $text);
        ActivityLog::record('bulk_sms.test', 'sms_campaigns', null, null, ['to' => $n, 'ok' => $error === null]);
        return back()->withInput()->with($error ? 'error' : 'success', $error ? 'The test SMS was not sent. ' . $error : 'Test SMS sent to ' . $n . '.');
    }

    public function store(Request $request)
    {
        $f = $this->filters($request);
        $rows = $this->recipients($f);
        if ($rows->isEmpty()) {
            throw ValidationException::withMessages(['batches' => 'Nobody with a valid mobile number matches. Choose other courses.']);
        }
        $id = DB::transaction(function () use ($f, $rows) {
            $id = DB::table('sms_campaigns')->insertGetId([
                'message' => $f['message'],
                'audience' => json_encode(['batches' => $f['batches'], 'who' => $f['who'], 'numbers' => $f['numbers'],
                    'courses' => DB::table('memberships')->whereIn('id', $f['batches'])->pluck('plan')->all()]),
                'total' => $rows->count(), 'status' => 'sending', 'created_by' => Auth::id(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($rows->chunk(500) as $chunk) {
                DB::table('sms_campaign_recipients')->insert($chunk->map(function ($r) use ($id) {
                    return ['campaign_id' => $id, 'student_id' => $r->id, 'mobile' => $r->number, 'status' => 'pending'];
                })->values()->all());
            }
            return $id;
        });
        ActivityLog::record('bulk_sms.create', 'sms_campaigns', $id, null, ['recipients' => $rows->count(), 'batches' => $f['batches'], 'who' => $f['who']]);
        return redirect()->route('admin.bulk-sms.show', $id);
    }

    public function show($id)
    {
        $c = $this->campaign($id);
        $failed = DB::table('sms_campaign_recipients as r')->leftJoin('students as s', 's.id', '=', 'r.student_id')
            ->where('r.campaign_id', $c->id)->where('r.status', 'failed')->select('r.*', 's.name')->limit(200)->get();
        return view('admin.bulk_sms.show', ['c' => $c, 'audience' => json_decode((string) $c->audience, true) ?: [], 'failed' => $failed, 'who' => self::WHO]);
    }

    /** Send the next few messages of a campaign (called again and again by the campaign page). */
    public function sendNext($id)
    {
        $c = $this->campaign($id);
        if ($c->status === 'stopped') {
            return response()->json($this->progress($c->id) + ['status' => 'stopped']);
        }
        // claim a step of pending rows, so two open pages never send the same message twice
        $token = 'claim' . str_random(8);
        $ids = DB::table('sms_campaign_recipients')->where('campaign_id', $c->id)->where('status', 'pending')->orderBy('id')->limit(self::STEP)->pluck('id');
        if ($ids->count()) {
            DB::table('sms_campaign_recipients')->whereIn('id', $ids)->where('status', 'pending')->update(['status' => 'sending', 'error' => $token]);
        }
        $rows = DB::table('sms_campaign_recipients as r')->leftJoin('students as s', 's.id', '=', 'r.student_id')
            ->where('r.campaign_id', $c->id)->where('r.status', 'sending')->where('r.error', $token)
            ->select('r.id as rid', 'r.mobile', 's.id', 's.name', 's.student_id')->get();
        foreach ($rows as $r) {
            $error = Sms::send($r->mobile, $this->fill($c->message, $r));
            DB::table('sms_campaign_recipients')->where('id', $r->rid)->update([
                'status' => $error ? 'failed' : 'sent', 'error' => $error ? mb_substr($error, 0, 255) : null, 'sent_at' => Carbon::now(),
            ]);
        }
        $p = $this->progress($c->id);
        $status = $p['pending'] === 0 && $p['sending'] === 0 ? 'done' : 'sending';
        DB::table('sms_campaigns')->where('id', $c->id)->update(['sent' => $p['sent'], 'failed' => $p['failed'], 'status' => $status, 'updated_at' => now()]);
        return response()->json($p + ['status' => $status]);
    }

    public function stop($id)
    {
        $c = $this->campaign($id);
        DB::table('sms_campaigns')->where('id', $c->id)->where('status', 'sending')->update(['status' => 'stopped', 'updated_at' => now()]);
        ActivityLog::record('bulk_sms.stop', 'sms_campaigns', $c->id);
        return back()->with('success', 'Stopped. Messages already sent are not taken back; the rest can still be sent.');
    }

    /** Continue a stopped send, or send the failed ones again. */
    public function resume(Request $request, $id)
    {
        $c = $this->campaign($id);
        if ($request->input('failed')) {
            DB::table('sms_campaign_recipients')->where('campaign_id', $c->id)->where('status', 'failed')->update(['status' => 'pending', 'error' => null]);
        }
        // rows left half-way by a closed page go back in the queue
        DB::table('sms_campaign_recipients')->where('campaign_id', $c->id)->where('status', 'sending')->update(['status' => 'pending', 'error' => null]);
        DB::table('sms_campaigns')->where('id', $c->id)->update(['status' => 'sending', 'updated_at' => now()]);
        ActivityLog::record('bulk_sms.resume', 'sms_campaigns', $c->id, null, ['failed_again' => (bool) $request->input('failed')]);
        return redirect()->route('admin.bulk-sms.show', $c->id);
    }

    // ----- helpers -----------------------------------------------------------------------------

    private $lastSkipped = 0;

    private function filters(Request $request)
    {
        abort_unless(Schema::hasTable('sms_campaigns'), 409);
        $request->validate([
            'batches' => 'required|array|min:1',
            'batches.*' => 'integer',
            'who' => 'required|in:' . implode(',', array_keys(self::WHO)),
            'numbers' => 'required|in:mobile,whatsapp,both',
            'message' => 'required|string|max:' . self::MAX_LENGTH,
        ], ['batches.required' => 'Choose at least one course.', 'message.required' => 'Write the message.']);
        return [
            'batches' => array_values(array_unique(array_map('intval', $request->input('batches')))),
            'who' => $request->input('who'),
            'numbers' => $request->input('numbers'),
            'message' => trim(str_replace("\r\n", "\n", $request->input('message'))),
        ];
    }

    /** Students of the chosen courses, one row per Bangladesh mobile number (repeated numbers once). */
    private function recipients(array $f)
    {
        $today = Carbon::today()->toDateString();
        $q = DB::table('batch_students as bs')->join('students as s', 's.id', '=', 'bs.student_id')
            ->whereIn('bs.batch_id', $f['batches'])->where('s.status', '!=', '0');
        if ($f['who'] === 'running') {
            $q->where('bs.enroll_status', 1)->where('bs.subscription_end', '>=', $today);
        } elseif ($f['who'] === 'enrolled') {
            $q->where('bs.enroll_status', 1);
        } else {
            $q->where('bs.enroll_status', 0);
        }
        $students = $q->select('s.id', 's.name', 's.student_id', 's.mobile', 's.whatsapp_number')->distinct()->orderBy('s.id')->get();

        $seen = [];
        $out = collect();
        $skipped = 0;
        foreach ($students as $s) {
            $nums = [];
            if ($f['numbers'] !== 'whatsapp') $nums[] = $s->mobile;
            if ($f['numbers'] !== 'mobile') $nums[] = $s->whatsapp_number;
            $any = false;
            foreach ($nums as $raw) {
                $n = PhoneListController::clean($raw);
                if (!PhoneListController::isBdMobile($n)) continue;
                $any = true;
                if (isset($seen[$n])) continue;
                $seen[$n] = true;
                $out->push((object) ['id' => $s->id, 'name' => $s->name, 'student_id' => $s->student_id, 'number' => $n]);
            }
            if (!$any) $skipped++;
        }
        $this->lastSkipped = $skipped;
        return $out;
    }

    /** {name} and {id} filled in for one student. */
    private function fill($message, $r)
    {
        $sid = trim((string) ($r->student_id ?? '')) !== '' ? $r->student_id : sprintf('%06d', $r->id ?? 0);
        return strtr($message, ['{name}' => trim((string) ($r->name ?? '')) ?: 'Student', '{id}' => $sid]);
    }

    private function progress($id)
    {
        $by = DB::table('sms_campaign_recipients')->where('campaign_id', $id)->select('status', DB::raw('COUNT(*) AS n'))->groupBy('status')->pluck('n', 'status');
        return ['sent' => (int) ($by['sent'] ?? 0), 'failed' => (int) ($by['failed'] ?? 0), 'pending' => (int) ($by['pending'] ?? 0),
            'sending' => (int) ($by['sending'] ?? 0), 'total' => (int) $by->sum()];
    }

    private function batches()
    {
        $today = Carbon::today()->toDateString();
        $running = DB::table('batch_students')->where('enroll_status', 1)->where('subscription_end', '>=', $today)
            ->select('batch_id', DB::raw('COUNT(DISTINCT student_id) AS n'))->groupBy('batch_id')->pluck('n', 'batch_id');
        return DB::table('memberships')->orderBy('status', 'desc')->orderBy('id', 'desc')->get(['id', 'plan', 'status'])
            ->each(function ($b) use ($running) { $b->running = (int) ($running[$b->id] ?? 0); });
    }

    private function campaign($id)
    {
        abort_unless(Schema::hasTable('sms_campaigns'), 409);
        $c = DB::table('sms_campaigns')->where('id', (int) $id)->first();
        abort_unless($c, 404);
        return $c;
    }
}
