<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Read-only list of the website's admission form (table `admission`). The form's BMDC no., session,
 * college, address, payment method and transaction ID are stored only there, so this is the one
 * place an admin can see them. Each form is shown with:
 *   - its payment: the paidmembers row with the form's transaction ID (same student preferred);
 *   - its enrolment: the newest batch_students row of the same student and batch (price, paid, due).
 * Nothing here writes to the database.
 */
class AdmissionFormController extends Controller
{
    const PAY = ['approved' => 'Payment approved', 'pending' => 'Payment pending', 'rejected' => 'Payment rejected',
        'removed' => 'Payment removed', 'none' => 'No payment found'];
    const DUE = ['owes' => 'Owes money', 'paid' => 'Fully paid', 'none' => 'No enrolment'];

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $batch = ctype_digit((string) $request->query('batch')) ? (int) $request->query('batch') : null;
        $pay = isset(self::PAY[$request->query('pay')]) ? $request->query('pay') : '';
        $due = isset(self::DUE[$request->query('due')]) ? $request->query('due') : '';

        $rows = DB::table('admission as a')
            ->leftJoin('students as s', 's.id', '=', 'a.pb_id')
            ->leftJoin('memberships as m', 'm.id', '=', 'a.batch_id')
            ->when($q !== '', function ($w) use ($q) {
                $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q) . '%';
                $w->where(function ($o) use ($like, $q) {
                    foreach (['a.name', 'a.phone_number', 'a.email', 'a.bmdc', 'a.transaction_id', 'a.college', 's.student_id'] as $col) {
                        $o->orWhere($col, 'like', $like);
                    }
                    if (ctype_digit($q)) {
                        $o->orWhere('a.pb_id', (int) $q);
                    }
                });
            })
            ->when($batch, function ($w) use ($batch) {
                $w->where('a.batch_id', $batch);
            })
            ->select('a.*', 's.name as student_name', 's.student_id as student_code', 'm.plan')
            ->orderBy('a.id', 'desc')
            ->get();

        $this->attachPayments($rows);
        $this->attachEnrolments($rows);

        $rows = $rows->filter(function ($r) use ($pay, $due) {
            return ($pay === '' || $r->pay_state === $pay) && ($due === '' || $r->due_state === $due);
        })->values();

        // Totals of the whole filtered list. An enrolment shared by two forms is counted once.
        $enrolments = $rows->filter(function ($r) { return $r->enrolment; })->unique(function ($r) { return $r->enrolment->id; });
        $totals = [
            'forms'    => $rows->count(),
            'approved' => $rows->where('pay_state', 'approved')->sum(function ($r) { return (float) $r->payment->amount; }),
            'pending'  => $rows->where('pay_state', 'pending')->sum(function ($r) { return (float) $r->payment->amount; }),
            'price'    => $enrolments->sum(function ($r) { return (float) $r->enrolment->payable; }),
            'paid'     => $enrolments->sum(function ($r) { return (float) $r->enrolment->paid; }),
            'due'      => $enrolments->sum(function ($r) { return max(0, (float) $r->enrolment->payable - (float) $r->enrolment->paid); }),
            'owing'    => $enrolments->filter(function ($r) { return $r->due_state === 'owes'; })->count(),
        ];

        $perPage = 50;
        $page = max(1, (int) $request->query('page', 1));
        $forms = new LengthAwarePaginator($rows->forPage($page, $perPage)->values(), $rows->count(), $perPage, $page,
            ['path' => url('/admin/admission-forms'), 'query' => array_filter(['q' => $q, 'batch' => $batch, 'pay' => $pay, 'due' => $due])]);

        $batches = DB::table('admission as a')->join('memberships as m', 'm.id', '=', 'a.batch_id')
            ->distinct()->orderBy('m.id', 'desc')->get(['m.id', 'm.plan']);
        $total = DB::table('admission')->count();
        $payStates = self::PAY;
        $dueStates = self::DUE;

        return view('admin.admission_forms.index', compact('forms', 'q', 'batch', 'pay', 'due', 'batches', 'total', 'totals', 'payStates', 'dueStates'));
    }

    /** $r->payment (paidmembers row or null) and $r->pay_state (approved|pending|rejected|removed|none). */
    private function attachPayments($rows)
    {
        $trx = $rows->pluck('transaction_id')->map(function ($t) { return trim((string) $t); })->filter()->unique()->values();
        $payments = collect();
        foreach ($trx->chunk(500) as $chunk) {
            $payments = $payments->merge(DB::table('paidmembers')->whereIn('transaction', $chunk->all())
                ->orderBy('id', 'desc')->get(['id', 'student_id', 'batch_id', 'amount', 'mar', 'transaction', 'is_approve', 'status', 'created_at']));
        }
        $byTrx = $payments->groupBy(function ($p) { return strtolower(trim($p->transaction)); });

        foreach ($rows as $r) {
            $candidates = $byTrx->get(strtolower(trim((string) $r->transaction_id)), collect());
            $p = $candidates->firstWhere('student_id', $r->pb_id) ?: $candidates->first();
            $r->payment = $p;
            if (!$p) {
                $r->pay_state = 'none';
            } elseif ((int) $p->status === 2) {
                $r->pay_state = 'removed';
            } else {
                $r->pay_state = [0 => 'pending', 1 => 'approved', 2 => 'rejected'][(int) $p->is_approve] ?? 'pending';
            }
        }
    }

    /** $r->enrolment (newest batch_students row of the student in that batch, or null) and $r->due_state. */
    private function attachEnrolments($rows)
    {
        $enrol = collect();
        foreach ($rows->pluck('pb_id')->unique()->chunk(500) as $chunk) {
            $enrol = $enrol->merge(DB::table('batch_students')->whereIn('student_id', $chunk->all())
                ->orderBy('id', 'desc')->get(['id', 'student_id', 'batch_id', 'payable', 'paid', 'enroll_status', 'subscription_end']));
        }
        $newest = [];
        foreach ($enrol as $e) {
            $key = $e->student_id . '-' . $e->batch_id;
            if (!isset($newest[$key])) {
                $newest[$key] = $e;
            }
        }
        $now = date('Y-m-d H:i:s');
        foreach ($rows as $r) {
            $e = $newest[$r->pb_id . '-' . $r->batch_id] ?? null;
            $r->enrolment = $e;
            if (!$e) {
                $r->due_state = 'none';
                $r->enrol_state = null;
                continue;
            }
            $r->due_state = (float) $e->payable - (float) $e->paid > 0 ? 'owes' : 'paid';
            if ((int) $e->enroll_status === 0) {
                $r->enrol_state = ['warning', 'Pending'];
            } elseif ((int) $e->enroll_status === 2) {
                $r->enrol_state = ['neutral', 'Rejected'];
            } elseif ($e->subscription_end && $e->subscription_end <= $now) {
                $r->enrol_state = ['neutral', 'Ended'];
            } else {
                $r->enrol_state = ['success', 'Active'];
            }
        }
    }
}
