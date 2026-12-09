<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Membership;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MembershipController extends Controller
{
    /**
     * Batches: ?status=current|archived, ?search=. Each row carries its durations and fees, its
     * website card and its active students, so a batch that cannot be bought is visible.
     */
    public function all(Request $request)
    {
        $status = $request->query('status') === 'archived' ? 'archived' : 'current';
        $search = trim((string) $request->query('search', ''));
        $now = now();

        $base = function ($status) use ($search) {
            return Membership::where('status', $status === 'archived' ? 0 : 1)
                ->when($search !== '', function ($q) use ($search) {
                    $q->where('plan', 'like', '%' . addcslashes($search, '%_\\') . '%');
                });
        };

        $allbatch = $base($status)
            ->selectSub(function ($c) use ($now) {
                $c->from('batch_students')->selectRaw('count(*)')->whereColumn('batch_students.batch_id', 'memberships.id')
                    ->where('enroll_status', 1)->where('subscription_end', '>', $now);
            }, 'active_count')
            ->addSelect('memberships.*')
            ->orderBy('id', 'desc')
            ->paginate(25)
            ->appends(array_filter(['status' => $status === 'archived' ? 'archived' : null, 'search' => $search]));

        $ids = $allbatch->pluck('id')->all();
        $durations = DB::table('batch_duration')->whereIn('bd_batch_id', $ids)->orderBy('bd_duration')
            ->get(['bd_id', 'bd_batch_id', 'bd_duration', 'bd_fee'])->groupBy('bd_batch_id');
        $cards = DB::table('batchpackages')->whereIn('batch_id', $ids)->where('status', 1)
            ->get(['id', 'batch_id', 'title', 'showing_status'])->keyBy('batch_id');

        $tabs = [
            'current' => ['label' => 'Current', 'count' => $base('current')->count(), 'url' => url('/admin/addmition/batch') . ($search !== '' ? '?search=' . urlencode($search) : '')],
            'archived' => ['label' => 'Archived', 'count' => $base('archived')->count(), 'url' => url('/admin/addmition/batch') . '?' . http_build_query(array_filter(['status' => 'archived', 'search' => $search]))],
        ];

        return view('admin.batch.all', compact('allbatch', 'durations', 'cards', 'tabs', 'status', 'search'));
    }

    /** Undo an archive (status back to 1), logged. */
    public function restore($id)
    {
        $batch = Membership::find($id);
        if (!$batch) {
            return redirect('admin/addmition/batch?status=archived')->with('error', 'This batch no longer exists.');
        }
        $before = ['status' => $batch->status];
        $batch->status = 1;
        $batch->save();
        \App\Services\Admin\ActivityLog::record('batch.restore', 'memberships', $batch->id, $before, ['status' => 1]);

        return redirect('admin/addmition/batch?status=archived')->with('success', 'Batch restored.');
    }

    const TYPES = ['dentistry' => 'Dentistry', 'medicine' => 'Medicine', 'online' => 'Online', 'bcs' => 'BCS'];

    public function add()
    {
        $batch = new Membership();
        $batch->forceFill(['type' => 'dentistry', 'courier' => 0, 'show' => 1]);
        return view('admin.batch.form', ['batch' => $batch]);
    }

    public function submit(Request $request)
    {
        $data = $this->batchData($request, null);
        $now = Carbon::now()->toDateTimeString();
        $id = DB::table('memberships')->insertGetId($data + ['batch_id' => 0, 'status' => 1, 'created_at' => $now, 'updated_at' => $now]);
        DB::table('memberships')->where('id', $id)->update(['batch_id' => $id]);   // the old form defaulted the number to the next id
        \App\Services\Admin\ActivityLog::record('batch.create', 'memberships', $id, null, $data);

        return redirect('admin/addmition/batch/edit/' . $id)->with('success', 'Batch “' . $data['plan'] . '” added. Next, add its duration and fee so students can buy it.');
    }

    public function edit($id)
    {
        $batch = Membership::findOrFail($id);
        $durations = DB::table('batch_duration')->where('bd_batch_id', (string) $batch->id)->orderBy('bd_duration')->get();
        $card = DB::table('batchpackages')->where('batch_id', $batch->id)->where('status', 1)->first(['id', 'title', 'showing_status']);
        $active = DB::table('batch_students')->where('batch_id', $batch->id)->where('enroll_status', 1)->where('subscription_end', '>', Carbon::now())->count();
        return view('admin.batch.form', compact('batch', 'durations', 'card', 'active'));
    }

    public function update(Request $request)
    {
        $batch = Membership::findOrFail((int) $request->input('id'));
        $data = $this->batchData($request, $batch);
        $before = [];
        $after = [];
        foreach ($data as $col => $value) {
            if ((string) $batch->getOriginal($col) !== (string) $value) {
                $before[$col] = $batch->getOriginal($col);
                $after[$col] = $value;
            }
        }
        if ($after) {
            DB::table('memberships')->where('id', $batch->id)->update($after + ['updated_at' => Carbon::now()->toDateTimeString()]);
            \App\Services\Admin\ActivityLog::record('batch.update', 'memberships', $batch->id, $before, $after);
        }
        return redirect('admin/addmition/batch/edit/' . $batch->id)->with('success', $after ? 'Batch saved.' : 'Nothing changed.');
    }

    /** Validated batch columns. The type list keeps an old value that is not in it. */
    private function batchData(Request $request, $batch)
    {
        $types = array_keys(self::TYPES);
        if ($batch && $batch->type !== null && $batch->type !== '') {
            $types[] = $batch->type;
        }
        $this->validate($request, [
            'plan'              => 'required|string|max:255',
            'type'              => 'nullable|in:' . implode(',', array_unique($types)),
            'graduation'        => 'nullable|string|max:255',
            'duration'          => 'nullable|string|max:255',
            'ammount'           => 'nullable|string|max:255',
            'subscription_days' => 'nullable|integer|min:1|max:3650',
        ], [
            'plan.required' => 'Please enter the batch name.',
            'subscription_days.integer' => 'Enter a number of days.',
        ]);
        $text = function ($f) use ($request) { $v = trim((string) $request->input($f)); return $v === '' ? null : $v; };
        return [
            'plan'              => trim($request->input('plan')),
            'type'              => $text('type'),
            'graduation'        => $text('graduation'),
            'duration'          => $text('duration'),
            'ammount'           => $text('ammount'),
            'subscription_days' => (int) $request->input('subscription_days'),   // 0 = the 365-day default
            'show'              => $request->input('show') ? 1 : 0,
            'courier'           => $request->input('courier') ? 1 : 0,
        ];
    }

    /**
     * Archives a batch (status 0): it leaves the admin lists but the row stays, so its
     * enrolments, payments, lectures and exams keep their batch. It used to be deleted.
     */
    public function delete($id)
    {
        $batch = Membership::find($id);
        if (!$batch) {
            return back()->with('error', 'This batch no longer exists.');
        }

        $before = ['status' => $batch->status];
        $batch->status = 0;
        $batch->save();
        \App\Services\Admin\ActivityLog::record('batch.archive', 'memberships', $batch->id, $before, ['status' => 0]);

        return redirect('admin/addmition/batch')->with('success', 'Batch archived. It is kept under "Archived" and can be restored.');
    }

    //bt modification add batch duration
    public function showDuration(Request $request)
    {
        $allBatchDuration = DB::table('batch_duration as d')
            ->leftJoin('memberships as m', function ($joinOne) {
                $joinOne->on('d.bd_batch_id', '=', 'm.id');
            })
            ->select('bd_id', 'd.bd_batch_id', 'm.plan', 'm.id', 'd.bd_duration', 'd.bd_fee', 'd.information')
            ->when($request->search, function ($q) use ($request) {
                $q->where('m.plan', 'like', '%' . addcslashes($request->search, '%_\\') . '%');
            })
            ->when(ctype_digit((string) $request->batch), function ($q) use ($request) {
                $q->where('d.bd_batch_id', $request->batch);
            })
            ->orderBy('bd_id', 'desc')
            ->paginate(20)
            ->appends(request()->query());
        return view('admin.batch.showbatchduration', compact('allBatchDuration'));
    }

    public function addBatchDuration()
    {
        $duration = (object) ['bd_id' => null, 'bd_batch_id' => (string) request()->query('batch'), 'bd_duration' => null, 'bd_fee' => null, 'information' => null, 'subscription_end' => null];
        return $this->durationForm($duration);
    }

    public function storeBatchDuration(Request $request)
    {
        $data = $this->durationData($request, true);
        $id = DB::table('batch_duration')->insertGetId($data);
        \App\Services\Admin\ActivityLog::record('batch_duration.create', 'batch_duration', $id, null, $data);
        return redirect(route('show.duration') . '?batch=' . $data['bd_batch_id'])->with('success', 'Duration and fee added.');
    }

    public function editBatchDuration($id)
    {
        $duration = DB::table('batch_duration')->where('bd_id', $id)->first();
        abort_if(!$duration, 404);
        return $this->durationForm($duration);
    }

    /** The batch of a duration is not changed here: enrolments point to the duration. */
    public function updateBatchDuration(Request $request)
    {
        $duration = DB::table('batch_duration')->where('bd_id', (int) $request->input('bd_id'))->first();
        abort_if(!$duration, 404);
        $data = $this->durationData($request, false);
        $before = [];
        $after = [];
        foreach ($data as $col => $value) {
            $old = $duration->$col;
            $same = $col === 'subscription_end' ? substr((string) $old, 0, 10) === substr((string) $value, 0, 10) : (string) $old === (string) $value;
            if (!$same) {
                $before[$col] = $old;
                $after[$col] = $value;
            }
        }
        if ($after) {
            DB::table('batch_duration')->where('bd_id', $duration->bd_id)->update($after);
            \App\Services\Admin\ActivityLog::record('batch_duration.update', 'batch_duration', $duration->bd_id, $before, $after);
        }
        return redirect(route('show.duration') . '?batch=' . $duration->bd_batch_id)->with('success', $after ? 'Duration and fee saved.' : 'Nothing changed.');
    }

    private function durationForm($duration)
    {
        $batches = DB::table('memberships')->where('status', 1)->orWhere('id', (int) $duration->bd_batch_id)->orderBy('id', 'desc')->get(['id', 'plan', 'status']);
        $buyers = $duration->bd_id ? DB::table('batch_students')->where('bd_id', $duration->bd_id)->count() : 0;
        return view('admin.batch.duration-form', compact('duration', 'batches', 'buyers'));
    }

    private function durationData(Request $request, $withBatch)
    {
        $this->validate($request, ($withBatch ? ['batch_id' => 'required|integer|exists:memberships,id'] : []) + [
            'batch_duration'   => 'required|integer|min:1|max:3650',
            'batch_fee'        => 'required|integer|min:0|max:10000000',
            'information'      => 'nullable|string|max:500',
            'subscription_end' => 'nullable|date|after:2000-01-01',
        ], [
            'batch_id.required'       => 'Choose the batch.',
            'batch_duration.required' => 'Enter how many days of access this buys.',
            'batch_fee.required'      => 'Enter the fee in Taka (0 for free).',
        ]);
        $info = trim((string) $request->input('information'));
        $data = [
            'bd_duration'      => (int) $request->input('batch_duration'),
            'bd_fee'           => (int) $request->input('batch_fee'),
            'information'      => $info === '' ? null : $info,
            'subscription_end' => $request->filled('subscription_end') ? Carbon::parse($request->input('subscription_end'))->endOfDay()->toDateTimeString() : null,
        ];
        if ($withBatch) {
            $data = ['bd_batch_id' => (string) (int) $request->input('batch_id')] + $data;
        }
        return $data;
    }

    /**
     * Student summary for one batch: quiz marks (exams linked to a lecture of the batch), exam marks
     * (exams linked to the batch without a lecture), video marks (2 per lecture watched at least twice)
     * and the total. Same rules as before; 4 grouped queries instead of 3 per student.
     */
    public function summaryReport(Request $request)
    {
        $batches = DB::table('memberships')->select('id', 'plan')->orderBy('plan')->get();
        $batch = $request->filled('batch') ? $batches->firstWhere('id', (int) $request->query('batch')) : null;
        $rows = collect();

        if ($batch) {
            $b = (int) $batch->id;
            $marks = function ($withLecture) use ($b) {
                return DB::table('modeltest_answers as a')
                    ->join('modeltest_batches as b', 'a.modeltest_id', '=', 'b.modeltest_id')
                    ->where('b.membershipe_id', $b)
                    ->{$withLecture ? 'whereNotNull' : 'whereNull'}('b.lecture_id')
                    ->groupBy('a.student_id')
                    ->selectRaw('a.student_id, sum(a.point) as marks')
                    ->pluck('marks', 'a.student_id');
            };
            $quiz = $marks(true);
            $exam = $marks(false);
            $video = DB::table('watch_count')->where('batch_id', $b)->where('count', '>=', 2)
                ->groupBy('user_id')->selectRaw('user_id, count(id) * 2 as marks')->pluck('marks', 'user_id');

            $ids = $quiz->keys()->merge($exam->keys())->unique()->values();
            $students = DB::table('students')->whereIn('id', $ids)->select('id', 'student_id', 'name', 'mobile')->get()->keyBy('id');

            $rows = $ids->map(function ($id) use ($quiz, $exam, $video, $students) {
                $s = $students->get($id);
                $q = (float) $quiz->get($id, 0);
                $e = (float) $exam->get($id, 0);
                $v = (float) $video->get((string) $id, 0);
                return (object) ['id' => $id, 'code' => $s->student_id ?? null, 'name' => $s->name ?? null, 'mobile' => $s->mobile ?? null,
                    'quiz' => $q, 'exam' => $e, 'video' => $v, 'total' => $q + $e + $v];
            })->sort(function ($x, $y) {
                return $y->total <=> $x->total ?: $x->id <=> $y->id;
            })->values();
        }

        return view('admin.report.student_summary', compact('batches', 'batch', 'rows'));
    }

    /** The old form posted here; the report now takes ?batch= so it can be linked and refreshed. */
    public function summaryReportDataload(Request $request)
    {
        return redirect()->route('report.summary', $request->filled('batch_id') ? ['batch' => (int) $request->input('batch_id')] : []);
    }




}
