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

    public function add()
    {
        $lastId = Membership:: where('status', 1)->latest('id')->get()[0];
        return view('admin.batch.add', compact('lastId'));
    }

    public function submit(Request $request)
    {
        $data = [];
        $data['plan'] = $request->plan;
        $data['type'] = $request->type;
        $data['graduation'] = $request->graduation;
        $data['duration'] = $request->duration;
        $data['ammount'] = $request->ammount;
        $data['batch_id'] = $request->batch_id;
        $data['created_at'] = Carbon:: now()->toDateTimeString();

        if (isset($request->show)) {
            $data['show'] = 1;
        } else {
            $data['show'] = 0;
        }

        if (isset($request->courier)) {
            $data['courier'] = 1;
        } else {
            $data['courier'] = 0;
        }

        $batch = Membership:: insert($data);
        if ($batch) {
            session()->flash('success');
            return redirect('admin/addmition/batch');
        } else {
            return back();
        }
    }

    public function edit($id)
    {
        $data = Membership:: where('status', 1)->where('id', $id)->first();
        return view('admin.batch.edit', compact('data'));
    }

    public function update(Request $request)
    {
        $id = $request->id;

        $data = [];
        $data['plan'] = $request->plan;
        $data['type'] = $request->type;
        $data['duration'] = $request->duration;
        $data['graduation'] = $request->graduation;
        $data['ammount'] = $request->ammount;
        $data['batch_id'] = $request->batch_id;

        if (isset($request->show)) {
            $data['show'] = 1;
        } else {
            $data['show'] = 0;
        }
        
        if (isset($request->courier)) {
            $data['courier'] = 1;
        } else {
            $data['courier'] = 0;
        }

        $batch = Membership:: where('id', $id)->update($data);
        if ($batch) {
            session()->flash('update');
            return redirect('admin/addmition/batch');
        } else {
            return back();
        }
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
        $batch_list = DB::table('memberships')
            ->select('id', 'plan')->orderBy('id', 'desc')
            ->get();
        $selected = request()->query('batch');
        return view('admin.batch.addduration', compact('batch_list', 'selected'));
    }

    public function storeBatchDuration(Request $request)
    {
        $data = [];
        $data['bd_batch_id'] = $request->batch_id;
        $data['bd_duration'] = $request->batch_duration;
        $data['bd_fee'] = $request->batch_fee;
        $data['information'] = $request->information;
        $data['subscription_end'] = $request->subscription_end;


        $store = DB::table('batch_duration')
            ->insert($data);

        if ($store) {
            return redirect(route('show.duration'))->with('success', 'Duration and fee added.');
        } else {
            return back();
        }
    }

    public function editBatchDuration($id)
    {
        $editdata = DB::table('batch_duration as d')
            ->leftJoin('memberships as m', function ($joinOne) {
                $joinOne->on('d.bd_batch_id', '=', 'm.id');
            })
            ->where('d.bd_id', '=', $id)
            ->select('d.bd_id', 'd.bd_batch_id', 'm.plan', 'd.bd_duration', 'd.bd_fee', 'd.information', 'd.subscription_end')
            ->get();
        return view('admin.batch.editbatchduration', compact('editdata'));
    }

    public function updateBatchDuration(Request $request)
    {
        $id = $request->bd_id;
        $data = [];
     //   $data['bd_batch_id'] = $request->batch_id;
        $data['bd_duration'] = $request->batch_duration;
        $data['bd_fee'] = $request->batch_fee;
        $data['information'] = $request->information;
        $data['subscription_end'] = $request->subscription_end;

        $store = DB::table('batch_duration')
            ->Where('bd_id', '=', $id)
            ->update($data);

        if ($store) {
            return redirect(route('show.duration'))->with('success', 'Duration and fee saved.');
        } else {
            return back();
        }
    }

    public function summaryReport()
    {
        $showReport = 0;
        $batchData = DB::table('memberships')
            ->select('id', 'plan')
            ->orderBy('plan', 'asc')
            ->get();

        return view('admin.report.student_summary', compact('showReport', 'batchData'));
    }

    public function summaryReportDataload(Request $request)
    {
        $showReport = 1;

        $batchData = DB::table('memberships')
            ->select('id', 'plan')
            ->orderBy('plan', 'asc')
            ->get();

//        $reportDataCount = DB::table('sub_summary_info')
//            ->where('membershipe_id', $request->batch_id)
//           ->select('student_id', 'name', 'mobile', 'plan', 'exam_type', 'membershipe_id', DB::raw('SUM(point) as point'))
//            ->groupBy('student_id', 'name', 'mobile', 'plan', 'exam_type', 'membershipe_id')
//            ->get();

        $batchResult = DB::table('modeltest_answers as a')
            ->leftJoin('modeltest_batches as b', 'a.modeltest_id', '=', 'b.modeltest_id')
            ->leftJoin('memberships as m', 'b.membershipe_id', '=', 'm.id')
            ->leftJoin('students as s', 'a.student_id', '=', 's.id')
            ->where('b.membershipe_id', $request->batch_id)
            ->distinct()
            ->select('b.membershipe_id', 'm.plan', 'a.student_id', 's.name', 's.mobile', 'm.plan')
            ->get();

        return view('admin.report.student_summary', compact('showReport', 'batchData', 'batchResult'));
    }




}
