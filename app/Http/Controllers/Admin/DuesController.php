<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Admin\Concerns\ReturnsToList;
use App\Services\Admin\AdminActionException;
use App\Services\Admin\EnrolmentFilters;
use App\Services\Admin\SettlementService;
use App\Services\Admin\BulkSettlementService;
use App\Support\AdminAccess;
use Illuminate\Support\Facades\Auth;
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
        $sort = in_array($request->query('sort'), ['largest', 'oldest'], true) ? $request->query('sort') : 'newest';
        $available = SettlementService::available();
        $bulkId = preg_match('/^[0-9a-f-]{36}$/', (string) $request->query('bulk')) ? $request->query('bulk') : null;
        $isSuperAdmin = AdminAccess::can(Auth::user(), 'dues.bulk');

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
                    $w->orderByRaw('(bs.payable - bs.paid) desc')->orderBy('bs.id', 'desc');
                })
                ->when($sort === 'oldest', function ($w) {
                    $w->orderBy('bs.id');
                })
                ->when($sort === 'newest', function ($w) {
                    $w->orderBy('bs.id', 'desc');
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
                    ->when($bulkId, function ($w) use ($bulkId) {
                        $w->where('s.bulk_id', $bulkId);
                    })
                    ->select('s.*', 'st.name', 'm.plan', 'u.name as admin_name')
                    ->orderBy('s.id', 'desc')
                    ->paginate(50)
                : new \Illuminate\Pagination\LengthAwarePaginator([], 0, 50);
        }
        $items->appends(array_filter(['tab' => $tab === 'settled' ? 'settled' : null, 'bulk' => $bulkId, 'batch' => $batch, 'q' => $q, 'sub' => $sub, 'sort' => $sort === 'newest' ? null : $sort]));

        $batchData = DB::table('memberships')->select('id', 'plan')->orderBy('id', 'desc')->get();

        return view('admin.dues.index', compact('tab', 'items', 'summary', 'batch', 'q', 'sub', 'sort', 'batchData', 'available', 'bulkId', 'isSuperAdmin'));
    }

    public function show(Request $request, $id)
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

        // Opened from Renewal history: the payment the discount is given on.
        $renewal = null;
        if (ctype_digit((string) $request->query('renewal'))) {
            $renewal = DB::table('batch_subscription_history')->where('id', $request->query('renewal'))
                ->where('student_id', $e->student_id)->where('batch_id', $e->batch_id)->first();
        }

        return view('admin.dues.settle', [
            'kind' => $renewal ? 'discount' : (isset(SettlementService::KINDS[$request->query('kind')]) ? $request->query('kind') : 'paid'),
            'renewal' => $renewal,
            'e' => $e,
            'due' => SettlementService::due($e),
            'settlements' => $settlements,
            'available' => SettlementService::available(),
            'back' => $renewal ? $this->listUrl('admin/payment_history') : $this->listUrl('admin/dues'),
        ]);
    }

    public function store(Request $request, $id, SettlementService $settlements)
    {
        $data = $request->validate([
            'kind' => 'required|in:paid,waived,discount',
            'discount_type' => 'nullable|in:amount,percent',
            'percent' => 'nullable|required_if:discount_type,percent|numeric|min:0.01|max:100',
            'renewal' => 'nullable|integer',
            'amount' => 'required_unless:discount_type,percent|nullable|numeric|min:1|max:10000000',
            'received_on' => 'nullable|required_if:kind,paid|date|before_or_equal:today',
            'reference' => 'nullable|string|max:255',
            'note' => 'nullable|required_if:kind,waived|string|max:1000',
        ], [
            'received_on.required_if' => 'Enter the date the money was received.',
            'note.required_if' => 'Write why the due is waived.',
            'percent.required_if' => 'Enter the discount percentage.',
            'amount.required_unless' => 'Enter the amount.',
        ]);

        $reference = $data['reference'] ?? null;
        if ($data['kind'] === 'discount') {
            $e = DB::table('batch_students')->where('id', $id)->first();
            abort_if(!$e, 404);
            if (($data['discount_type'] ?? 'amount') === 'percent') {
                // Percent of the enrolment's price; the server works it out, rounded to whole taka.
                $data['amount'] = round((float) $e->payable * (float) $data['percent'] / 100);
                $reference = rtrim(rtrim(number_format((float) $data['percent'], 2, '.', ''), '0'), '.') . '% of ৳' . number_format((float) $e->payable);
                if ($data['amount'] < 1) {
                    return back()->withInput()->with('error', 'That percentage is less than ৳1.');
                }
            }
        }

        try {
            $settlements->settle($id, $data['kind'], $data['amount'], $data['received_on'] ?? null,
                $reference, $data['note'] ?? null, null, $data['kind'] === 'discount' ? ($data['renewal'] ?? null) : null);
        } catch (AdminActionException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $back = $request->input('back');
        $allowed = [url('admin/dues'), url('admin/payment_history')];
        $target = 'admin/dues';
        foreach ($allowed as $list) {
            if (is_string($back) && ($back === $list || strpos($back, $list . '?') === 0)) {
                $target = $back;
            }
        }

        $messages = [
            'paid' => 'Recorded ৳' . number_format($data['amount']) . ' as paid. The due is reduced.',
            'waived' => 'Waived ৳' . number_format($data['amount']) . '. The due is reduced.',
            'discount' => 'Gave a ৳' . number_format($data['amount']) . ' discount. The due is reduced.',
        ];
        return redirect($target)->with('success', $messages[$data['kind']]);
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

    // ---------------------------------------------------------------- bulk (super admin only)

    /** Criteria form; with ?preview=1 also the exact rows that would be settled. */
    public function bulk(Request $request, BulkSettlementService $bulk)
    {
        $this->requireSuperAdmin();
        $c = BulkSettlementService::criteria($request->query());
        $form = [
            'received_on' => (string) $request->query('received_on', ''),
            'reference' => mb_substr((string) $request->query('reference', ''), 0, 255),
            'note' => mb_substr((string) $request->query('note', ''), 0, 1000),
        ];

        $rows = null;
        $problems = [];
        if ($request->query('preview')) {
            if (!$c['kind']) {
                $problems[] = 'Choose "Paid earlier" or "Waived".';
            }
            if ($form['note'] === '') {
                $problems[] = 'Write a note: it is saved on every settlement in this bulk.';
            }
            if ($c['kind'] === 'paid' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['received_on'])) {
                $problems[] = 'Enter the date the money was received.';
            }
            if (!$problems) {
                $rows = $bulk->rows($c);
            }
        }

        $batchData = DB::table('memberships')->select('id', 'plan')->orderBy('id', 'desc')->get();
        return view('admin.dues.bulk', [
            'c' => $c, 'form' => $form, 'rows' => $rows, 'problems' => $problems, 'batchData' => $batchData,
            'tooMany' => $rows !== null && count($rows) > BulkSettlementService::MAX_ROWS,
            'fingerprint' => $rows !== null ? BulkSettlementService::fingerprint($rows) : null,
            'available' => SettlementService::available(),
        ]);
    }

    public function bulkRun(Request $request, BulkSettlementService $bulk)
    {
        $this->requireSuperAdmin();
        $data = $request->validate([
            'kind' => 'required|in:paid,waived',
            'note' => 'required|string|max:1000',
            'received_on' => 'nullable|required_if:kind,paid|date|before_or_equal:today',
            'reference' => 'nullable|string|max:255',
            'fingerprint' => 'required|string|size:64',
            'skip' => 'nullable|array|max:900',
            'skip.*' => 'integer',
            'checked' => 'accepted',
        ], [
            'checked.accepted' => 'Tick the box to confirm you checked the list.',
            'skip.max' => 'Too many rows skipped: narrow the criteria instead.',
        ]);
        $c = BulkSettlementService::criteria($request->all());

        try {
            $result = $bulk->run($c, $data['fingerprint'], $data['skip'] ?? [], $data['received_on'] ?? null,
                $data['reference'] ?? null, $data['note']);
        } catch (AdminActionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect(url('/admin/dues') . '?tab=settled&bulk=' . $result['bulk_id'])->with('success',
            'Settled ' . number_format($result['count']) . ' ' . str_plural('enrolment', $result['count']) .
            ' (৳' . number_format($result['total']) . '). You can undo the whole bulk from this list.');
    }

    public function bulkUndo($bulkId, BulkSettlementService $bulk)
    {
        $this->requireSuperAdmin();
        try {
            $n = $bulk->undo($bulkId);
        } catch (AdminActionException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Undid ' . number_format($n) . ' ' . str_plural('settlement', $n) . ' from this bulk.');
    }

    private function requireSuperAdmin()
    {
        abort_unless(AdminAccess::can(Auth::user(), 'dues.bulk'), 403, 'Bulk settlement needs the "settle in bulk" permission.');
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
