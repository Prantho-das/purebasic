<?php

namespace App\Services\Admin;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin → Payments → Payment checks. Finds payments that need a human look:
 *   twice    – one real transaction ID approved more than once for the same student and amount
 *   shared   – one real transaction ID on payments of different students
 *   other    – any other repeated real transaction ID (e.g. one copy pending, other amounts)
 *   unlinked – approved payment with no enrolment of that student in that batch
 *   overpaid – enrolment whose paid is more than its price
 * "Real" transaction IDs: 8+ letters and digits, both present. Names and words staff typed for
 * cash payments ("offline", "0", a name) repeat by design and are left out.
 *
 * Decisions are stored in payment_reviews; every action can be undone and is in the activity log.
 */
class PaymentCheckService
{
    const KINDS = [
        'twice'    => 'Approved twice',
        'shared'   => 'Shared by students',
        'other'    => 'Other repeats',
        'unlinked' => 'Not linked to an enrolment',
        'overpaid' => 'Paid more than price',
    ];

    private static $ready;

    public static function ready()
    {
        return self::$ready ?? (self::$ready = Schema::hasTable('payment_reviews'));
    }

    public static function realTransaction($t)
    {
        $t = trim((string) $t);
        return (bool) (preg_match('/^[A-Za-z0-9]{8,}$/', $t) && preg_match('/\d/', $t) && preg_match('/[A-Za-z]/', $t));
    }

    /** Open "looks fine" reviews: kind|ref => row. */
    public function reviews()
    {
        if (!self::ready()) {
            return collect();
        }
        return DB::table('payment_reviews as r')->leftJoin('users as u', 'u.id', '=', 'r.created_by')
            ->whereNull('r.undone_at')->where('r.action', 'ok')->orderBy('r.id', 'desc')
            ->get(['r.*', 'u.name as by_name'])
            ->keyBy(function ($r) { return $r->kind . '|' . $r->ref; });
    }

    /** All groups of every kind, each with ->kind, ->ref, ->payments / ->enrolment, ->review. */
    public function groups()
    {
        $reviews = $this->reviews();
        $out = array_fill_keys(array_keys(self::KINDS), []);

        // Repeated real transaction IDs (active payments only; removed copies are shown for context).
        $repeated = DB::table('paidmembers')->where('status', 1)->where('transaction', '<>', '')
            ->groupBy('transaction')->havingRaw('COUNT(*) > 1')->pluck('transaction')
            ->filter([self::class, 'realTransaction'])->values();
        $payments = $repeated->isEmpty() ? collect() : $this->payments(
            DB::table('paidmembers as p')->whereIn('p.transaction', $repeated->all()));
        foreach ($payments->groupBy(function ($p) { return strtolower(trim($p->transaction)); }) as $trx => $rows) {
            $active = $rows->where('status', 1);
            if ($active->count() < 2) {
                continue;
            }
            $students = $active->pluck('student_id')->unique()->count();
            $amounts = $active->pluck('amount')->map(function ($a) { return (float) $a; })->unique()->count();
            $approved = $active->where('is_approve', 1)->count();
            $kind = $students > 1 ? 'shared' : (($amounts === 1 && $approved > 1) ? 'twice' : 'other');
            $g = (object) ['kind' => $kind, 'ref' => 'trx:' . $trx, 'transaction' => $rows->first()->transaction,
                'payments' => $rows->sortBy('id')->values(),
                'extra' => $kind === 'twice' ? $active->where('is_approve', 1)->sum('amount') - $active->where('is_approve', 1)->max('amount') : 0];
            $g->review = $reviews->get($kind . '|' . $g->ref);
            $out[$kind][] = $g;
        }

        // Most money first; groups without recorded amounts last.
        $out['twice'] = collect($out['twice'])->sortByDesc('extra')->values()->all();
        foreach (['shared', 'other'] as $k) {
            $out[$k] = collect($out[$k])->sortByDesc(function ($g) { return $g->payments->max('id'); })->values()->all();
        }

        // Approved payments with no enrolment of that student in that batch.
        $unlinked = $this->payments(DB::table('paidmembers as p')->where('p.status', 1)->where('p.is_approve', 1)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('batch_students as b')->whereColumn('b.student_id', 'p.student_id')->whereColumn('b.batch_id', 'p.batch_id');
            }));
        foreach ($unlinked->sortByDesc('id') as $p) {
            $g = (object) ['kind' => 'unlinked', 'ref' => 'pay:' . $p->id, 'payments' => collect([$p]), 'extra' => 0];
            $g->review = $reviews->get('unlinked|' . $g->ref);
            $out['unlinked'][] = $g;
        }

        // Enrolments with paid above the price.
        $over = DB::table('batch_students as b')->leftJoin('students as s', 's.id', '=', 'b.student_id')
            ->leftJoin('memberships as m', 'm.id', '=', 'b.batch_id')
            ->whereRaw('b.paid > b.payable')->orderByRaw('b.paid - b.payable desc')
            ->get(['b.id', 'b.student_id', 'b.batch_id', 'b.payable', 'b.paid', 'b.enroll_status', 'b.created_at',
                's.name as student_name', 's.student_id as student_code', 'm.plan']);
        $overPayments = $over->isEmpty() ? collect() : $this->payments(DB::table('paidmembers as p')
            ->whereIn('p.student_id', $over->pluck('student_id')->unique()->all()))->groupBy(function ($p) { return $p->student_id . '-' . $p->batch_id; });
        foreach ($over as $e) {
            $g = (object) ['kind' => 'overpaid', 'ref' => 'enr:' . $e->id, 'enrolment' => $e,
                'payments' => $overPayments->get($e->student_id . '-' . $e->batch_id, collect())->sortBy('id')->values(),
                'extra' => (float) $e->paid - (float) $e->payable];
            $g->review = $reviews->get('overpaid|' . $g->ref);
            $out['overpaid'][] = $g;
        }

        return $out;
    }

    /** Duplicate copies removed here (not undone), each with all payments of its transaction ID. */
    public function removedGroups()
    {
        if (!self::ready()) {
            return [];
        }
        $rows = DB::table('payment_reviews as r')->leftJoin('users as u', 'u.id', '=', 'r.created_by')
            ->whereNull('r.undone_at')->where('r.action', 'removed')->orderBy('r.id', 'desc')->get(['r.*', 'u.name as by_name']);
        $out = [];
        foreach ($rows as $r) {
            $trx = substr($r->ref, 4);
            $g = (object) ['kind' => $r->kind, 'ref' => $r->ref, 'review' => $r, 'extra' => 0,
                'payments' => $this->payments(DB::table('paidmembers as p')->where('p.transaction', $trx))->sortBy('id')->values()];
            $g->transaction = optional($g->payments->first())->transaction ?: $trx;
            $out[] = $g;
        }
        return $out;
    }

    /** Payments with student, batch and the matching enrolment (newest of that student and batch). */
    private function payments($query)
    {
        $rows = $query->leftJoin('students as s', 's.id', '=', 'p.student_id')
            ->leftJoin('memberships as m', 'm.id', '=', 'p.batch_id')
            ->get(['p.id', 'p.student_id', 'p.batch_id', 'p.amount', 'p.mar', 'p.transaction', 'p.is_approve', 'p.status',
                'p.created_at', 'p.approved_at', 's.name as student_name', 's.student_id as student_code', 'm.plan']);
        if ($rows->isEmpty()) {
            return $rows;
        }
        $enrol = DB::table('batch_students')->whereIn('student_id', $rows->pluck('student_id')->unique()->all())
            ->orderBy('id', 'desc')->get(['id', 'student_id', 'batch_id', 'payable', 'paid', 'enroll_status']);
        $newest = [];
        foreach ($enrol as $e) {
            $newest[$e->student_id . '-' . $e->batch_id] = $newest[$e->student_id . '-' . $e->batch_id] ?? $e;
        }
        foreach ($rows as $p) {
            $p->enrolment = $newest[$p->student_id . '-' . $p->batch_id] ?? null;
            $p->other_enrolments = $enrol->where('student_id', $p->student_id)->where('batch_id', '!=', $p->batch_id)->count();
        }
        return $rows;
    }

    // ---------------------------------------------------------------- actions

    /** "Looks fine": the group leaves the "to check" list. */
    public function markOk($kind, $ref, $note)
    {
        $this->needTable();
        if (!isset(self::KINDS[$kind]) || !preg_match('/^(trx|pay|enr):[A-Za-z0-9]{1,100}$/', $ref)) {
            throw new AdminActionException('Unknown item.');
        }
        $open = DB::table('payment_reviews')->where('kind', $kind)->where('ref', $ref)->whereNull('undone_at')->exists();
        if ($open) {
            throw new AdminActionException('This item is already marked as checked.');
        }
        $id = DB::table('payment_reviews')->insertGetId(['kind' => $kind, 'ref' => $ref, 'action' => 'ok',
            'note' => $note, 'created_by' => Auth::id(), 'created_at' => date('Y-m-d H:i:s')]);
        ActivityLog::record('payment_check.ok', 'payment_reviews', $id, null, ['kind' => $kind, 'ref' => $ref, 'note' => $note]);
        return $id;
    }

    /**
     * Remove one copy of a payment approved twice: the payment gets the existing "removed" status
     * (kept, restorable) and, when asked, the same amount is taken off its enrolment's paid.
     */
    public function removeCopy($paymentId, $lowerPaid, $note)
    {
        $this->needTable();
        return DB::transaction(function () use ($paymentId, $lowerPaid, $note) {
            $p = DB::table('paidmembers')->where('id', $paymentId)->lockForUpdate()->first();
            if (!$p || (int) $p->status !== 1) {
                throw new AdminActionException('This payment is already removed or no longer exists.');
            }
            if (!self::realTransaction($p->transaction)) {
                throw new AdminActionException('Only payments with a real transaction ID can be removed here.');
            }
            $copies = DB::table('paidmembers')->where('transaction', $p->transaction)->where('status', 1)
                ->where('student_id', $p->student_id)->where('is_approve', 1)->where('amount', $p->amount)->where('id', '<>', $p->id)->count();
            if ($copies < 1 || (int) $p->is_approve !== 1) {
                throw new AdminActionException('No other approved copy of this payment exists, so it is not a duplicate.');
            }

            $enrolment = null;
            $adjust = null;
            if ($lowerPaid) {
                $enrolment = DB::table('batch_students')->where('student_id', $p->student_id)->where('batch_id', $p->batch_id)
                    ->orderBy('id', 'desc')->lockForUpdate()->first();
                if (!$enrolment) {
                    throw new AdminActionException('There is no enrolment to lower the paid amount on. Remove the copy without lowering paid.');
                }
                $adjust = min((float) $p->amount, (float) $enrolment->paid);
                if ($adjust <= 0) {
                    throw new AdminActionException('The enrolment shows nothing paid, so there is nothing to lower.');
                }
                DB::table('batch_students')->where('id', $enrolment->id)->update(['paid' => (float) $enrolment->paid - $adjust]);
                ActivityLog::record('enrolment.paid_fix', 'batch_students', $enrolment->id, ['paid' => (float) $enrolment->paid],
                    ['paid' => (float) $enrolment->paid - $adjust, 'reason' => 'duplicate payment ' . $p->id]);
            }

            DB::table('paidmembers')->where('id', $p->id)->update(['status' => 2]);
            ActivityLog::record('payment.archive', 'paidmembers', $p->id, ['status' => 1], ['status' => 2, 'reason' => 'duplicate copy']);

            $id = DB::table('payment_reviews')->insertGetId(['kind' => 'twice', 'ref' => 'trx:' . strtolower(trim($p->transaction)),
                'action' => 'removed', 'note' => $note, 'payment_id' => $p->id, 'enrolment_id' => $enrolment ? $enrolment->id : null,
                'paid_adjust' => $adjust, 'created_by' => Auth::id(), 'created_at' => date('Y-m-d H:i:s')]);
            ActivityLog::record('payment_check.remove_copy', 'payment_reviews', $id, null,
                ['payment' => $p->id, 'enrolment' => $enrolment ? $enrolment->id : null, 'paid_adjust' => $adjust]);
            return $adjust;
        });
    }

    /** Undo a review: "looks fine" goes back to the list; a removed copy is restored and paid put back. */
    public function undo($reviewId)
    {
        $this->needTable();
        return DB::transaction(function () use ($reviewId) {
            $r = DB::table('payment_reviews')->where('id', $reviewId)->lockForUpdate()->first();
            if (!$r || $r->undone_at) {
                throw new AdminActionException('This was already undone.');
            }
            if ($r->action === 'removed') {
                if ($r->payment_id) {
                    DB::table('paidmembers')->where('id', $r->payment_id)->where('status', 2)->update(['status' => 1]);
                    ActivityLog::record('payment.restore', 'paidmembers', $r->payment_id, ['status' => 2], ['status' => 1]);
                }
                if ($r->enrolment_id && $r->paid_adjust) {
                    $e = DB::table('batch_students')->where('id', $r->enrolment_id)->lockForUpdate()->first();
                    if ($e) {
                        DB::table('batch_students')->where('id', $e->id)->update(['paid' => (float) $e->paid + (float) $r->paid_adjust]);
                        ActivityLog::record('enrolment.paid_fix', 'batch_students', $e->id, ['paid' => (float) $e->paid],
                            ['paid' => (float) $e->paid + (float) $r->paid_adjust, 'reason' => 'undo duplicate removal']);
                    }
                }
            }
            DB::table('payment_reviews')->where('id', $r->id)->update(['undone_at' => date('Y-m-d H:i:s'), 'undone_by' => Auth::id()]);
            ActivityLog::record('payment_check.undo', 'payment_reviews', $r->id, ['action' => $r->action], null);
            return $r;
        });
    }

    private function needTable()
    {
        if (!self::ready()) {
            throw new AdminActionException('Run the latest database update (php artisan migrate) to record payment checks.');
        }
    }
}
