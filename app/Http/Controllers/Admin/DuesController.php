<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Admin\Concerns\ReturnsToList;
use App\Services\Admin\AdminActionException;
use App\Services\Admin\EnrolmentFilters;
use App\Services\Admin\SettlementService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Outstanding dues on approved enrolments, and manual settlement of old ones
 * (see SettlementService). Dues on pending or rejected requests are not debts and are not listed.
 */
class DuesController extends Controller
{
    use ReturnsToList;

    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'settled' ? 'settled' : 'outstanding';
        $batch = ctype_digit((string) $request->query('batch')) ? (int) $request->query('batch') : null;
        $q = trim((string) $request->query('q', ''));
        $sub = in_array($request->query('sub'), ['over', 'running'], true) ? $request->query('sub') : '';
        $sort = $request->query('sort') === 'largest' ? 'largest' : 'oldest';
        $available = SettlementService::available();

        $outstanding = $this->outstandingQuery($batch, $q, $sub);
        $summary = (clone $outstanding)->selectRaw('count(*) as n, coalesce(sum(bs.payable - bs.paid), 0) as total')->first();

        if ($tab === 'outstanding') {
            $items = $outstanding
                ->leftJoin('students as st', 'st.id', '=', 'bs.student_id')
                ->leftJoin('memberships as m', 'm.id', '=', 'bs.batch_id')
                ->select('bs.id', 'bs.student_id', 'bs.batch_id', 'bs.payable', 'bs.paid', 'bs.created_at', 'bs.subscription_end',
                    'st.name', 'st.mobile', 'm.plan')
                ->selectRaw('(bs.payable - bs.paid) as due')
                ->when($sort === 'largest', function ($w) {
                    $w->orderByRaw('(bs.payable - bs.paid) desc');
                }, function ($w) {
                    $w->orderBy('bs.created_at')->orderBy('bs.id');
                })
                ->paginate(50);
        } else {
            $items = $available
                ? DB::table('enrolment_settlements as s')
                    ->leftJoin('students as st', 'st.id', '=', 's.student_id')
                    ->leftJoin('memberships as m', 'm.id', '=', 's.batch_id')
                    ->leftJoin('users as u', 'u.id', '=', 's.created_by')
                    ->when($batch, function ($w) use ($batch) {
                        $w->where('s.batch_id', $batch);
                    })
                    ->when($q !== '', function ($w) use ($q) {
                        $w->whereIn('s.student_id', EnrolmentFilters::matchingStudents($q));
                    })
                    ->select('s.*', 'st.name', 'm.plan', 'u.name as admin_name')
                    ->orderBy('s.id', 'desc')
                    ->paginate(50)
                : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 50);
        }
        $items->appends(array_filter(['tab' => $tab === 'settled' ? 'settled' : null, 'batch' => $batch, 'q' => $q, 'sub' => $sub, 'sort' => $sort === 'largest' ? 'largest' : null]));

        $batchData = DB::table('memberships')->select('id', 'plan')->orderBy('id', 'desc')->get();

        return view('admin.dues.index', compact('tab', 'items', 'summary', 'batch', 'q', 'sub', 'sort', 'batchData', 'available'));
    }

    public function show($id)
    {
        $e = DB::table('batch_students as bs')
            ->leftJoin('students as st', 'st.id', '=', 'bs.student_id')
            ->leftJoin('memberships as m', 'm.id', '=', 'bs.batch_id')
            ->where('bs.id', $id)
            ->select('bs.*', 'st.name', 'st.mobile', 'm.plan')
            ->first();
        abort_if(!$e, 404);

        $settlements = SettlementService::available()
            ? DB::table('enrolment_settlements as s')->leftJoin('users as u', 'u.id', '=', 's.created_by')
                ->where('s.batch_student_id', $id)->orderBy('s.id', 'desc')->select('s.*', 'u.name as admin_name')->get()
            : collect();

        return view('admin.dues.settle', [
            'e' => $e,
            'due' => SettlementService::due($e),
            'settlements' => $settlements,
            'available' => SettlementService::available(),
            'back' => $this->listUrl('admin/dues'),
        ]);
    }

    public function store(Request $request, $id, SettlementService $settlements)
    {
        $data = $request->validate([
            'kind' => 'required|in:paid,waived',
            'amount' => 'required|numeric|min:1|max:10000000',
            'received_on' => 'nullable|required_if:kind,paid|date|before_or_equal:today',
            'reference' => 'nullable|string|max:255',
            'note' => 'nullable|required_if:kind,waived|string|max:1000',
        ], [
            'received_on.required_if' => 'Enter the date the money was received.',
            'note.required_if' => 'Write why the due is waived.',
        ]);

        try {
            $settlements->settle($id, $data['kind'], $data['amount'], $data['received_on'] ?? null,
                $data['reference'] ?? null, $data['note'] ?? null);
        } catch (AdminActionException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $back = $request->input('back');
        $list = url('admin/dues');
        $target = is_string($back) && ($back === $list || strpos($back, $list . '?') === 0) ? $back : 'admin/dues';

        return redirect($target)->with('success', $data['kind'] === 'paid'
            ? 'Recorded ৳' . number_format($data['amount']) . ' as paid. The due is reduced.'
            : 'Waived ৳' . number_format($data['amount']) . '. The due is reduced.');
    }

    public function undo($id, SettlementService $settlements)
    {
        try {
            $settlements->undo($id);
        } catch (AdminActionException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Settlement undone. The due is back as it was.');
    }

    private function outstandingQuery($batch, $q, $sub)
    {
        $now = Carbon::now();
        return DB::table('batch_students as bs')
            ->where('bs.enroll_status', 1)
            ->whereRaw('bs.payable > bs.paid')
            ->when($batch, function ($w) use ($batch) {
                $w->where('bs.batch_id', $batch);
            })
            ->when($q !== '', function ($w) use ($q) {
                $w->whereIn('bs.student_id', EnrolmentFilters::matchingStudents($q));
            })
            ->when($sub === 'over', function ($w) use ($now) {
                $w->where(function ($x) use ($now) {
                    $x->whereNull('bs.subscription_end')->orWhere('bs.subscription_end', '<=', $now);
                });
            })
            ->when($sub === 'running', function ($w) use ($now) {
                $w->where('bs.subscription_end', '>', $now);
            });
    }
}
