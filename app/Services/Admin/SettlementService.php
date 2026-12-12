<?php

namespace App\Services\Admin;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Manual settlement of an enrolment's due (payable - paid), for old records.
 *  - "paid":   money was received outside the system; adds the amount to batch_students.paid.
 *  - "waived": the amount is written off; lowers batch_students.payable.
 *  - "discount": a price reduction (amount or % of the payable); lowers batch_students.payable.
 *    It can be tied to the renewal-history payment it was given on (history_id).
 * Every settlement is a row in enrolment_settlements with before/after values, and an activity
 * log entry. No renewal-history row is created: old money must not count as today's income.
 */
class SettlementService
{
    const KINDS = ['paid' => 'Paid earlier', 'waived' => 'Waived', 'discount' => 'Discount'];

    /** Kinds a bulk settlement may use (a discount is always for one enrolment). */
    const BULK_KINDS = ['paid', 'waived'];

    /** Chip for a kind in lists. */
    public static function chip($kind)
    {
        $tones = ['paid' => 'success', 'waived' => 'info', 'discount' => 'warning'];
        return ['tone' => $tones[$kind] ?? 'neutral', 'label' => self::KINDS[$kind] ?? ucfirst((string) $kind)];
    }

    /** Whether discounts can be tied to a renewal-history row (migration run). */
    public static function linksRenewals()
    {
        static $has;
        return $has !== null ? $has : ($has = self::available() && Schema::hasColumn('enrolment_settlements', 'history_id'));
    }

    /** Discounts (not undone) given on renewal-history rows: [history_id => amount]. */
    public static function discountsForRenewals(array $historyIds)
    {
        if (!self::linksRenewals() || !$historyIds) {
            return [];
        }
        return DB::table('enrolment_settlements')->whereIn('history_id', $historyIds)->where('kind', 'discount')
            ->whereNull('undone_at')->groupBy('history_id')->selectRaw('history_id, sum(amount) as amount')
            ->pluck('amount', 'history_id')->map(function ($v) { return (float) $v; })->all();
    }

    public static function available()
    {
        return Schema::hasTable('enrolment_settlements');
    }

    public static function due($enrolment)
    {
        return round((float) $enrolment->payable - (float) $enrolment->paid, 2);
    }

    /** @return int the settlement id */
    public function settle($enrolmentId, $kind, $amount, $receivedOn = null, $reference = null, $note = null, $bulkId = null, $historyId = null)
    {
        if (!self::available()) {
            throw new AdminActionException('Settlements are not set up yet: run the database migration first.');
        }
        if (!isset(self::KINDS[$kind])) {
            throw new AdminActionException('Choose "paid", "waived" or "discount".');
        }
        $amount = round((float) $amount, 2);
        if ($amount <= 0) {
            throw new AdminActionException('The amount must be more than 0.');
        }

        return DB::transaction(function () use ($enrolmentId, $kind, $amount, $receivedOn, $reference, $note, $bulkId, $historyId) {
            $e = DB::table('batch_students')->where('id', $enrolmentId)->lockForUpdate()->first();
            if (!$e) {
                throw new AdminActionException('This enrolment no longer exists.');
            }
            $due = self::due($e);
            if ($due <= 0) {
                throw new AdminActionException('This enrolment has nothing due.');
            }
            if ($amount > $due) {
                throw new AdminActionException('The amount is more than the due (৳' . number_format($due) . ').');
            }

            if ($historyId) {
                $h = DB::table('batch_subscription_history')->where('id', $historyId)->first();
                if (!$h || (int) $h->student_id !== (int) $e->student_id || (int) $h->batch_id !== (int) $e->batch_id) {
                    throw new AdminActionException('That renewal payment is not for this student and batch.');
                }
            }

            $payable = (float) $e->payable;
            $paid = (float) $e->paid;
            $after = $kind === 'paid'
                ? ['payable' => $payable, 'paid' => $paid + $amount]
                : ['payable' => $payable - $amount, 'paid' => $paid];

            DB::table('batch_students')->where('id', $e->id)->update($after + [
                'updated_at' => Carbon::now(), 'updated_by' => Auth::id(),
            ]);

            $id = DB::table('enrolment_settlements')->insertGetId(($historyId && self::linksRenewals() ? ['history_id' => (int) $historyId] : []) + [
                'batch_student_id' => $e->id, 'student_id' => $e->student_id, 'batch_id' => $e->batch_id,
                'kind' => $kind, 'amount' => $amount, 'bulk_id' => $bulkId,
                'received_on' => $kind === 'paid' ? $receivedOn : null,
                'reference' => $reference !== null && $reference !== '' ? $reference : null,
                'note' => $note !== null && $note !== '' ? $note : null,
                'payable_before' => $payable, 'paid_before' => $paid,
                'payable_after' => $after['payable'], 'paid_after' => $after['paid'],
                'created_by' => Auth::id(), 'created_at' => Carbon::now(),
            ]);

            ActivityLog::record('enrolment.settle_' . $kind, 'batch_students', $e->id,
                ['payable' => $payable, 'paid' => $paid],
                $after + ['settlement_id' => $id, 'amount' => $amount] + ($bulkId ? ['bulk_id' => $bulkId] : []));

            return $id;
        });
    }

    /** Reverse one settlement (its amount only, so later changes to the enrolment are kept). */
    public function undo($settlementId)
    {
        if (!self::available()) {
            throw new AdminActionException('Settlements are not set up yet: run the database migration first.');
        }

        DB::transaction(function () use ($settlementId) {
            $s = DB::table('enrolment_settlements')->where('id', $settlementId)->lockForUpdate()->first();
            if (!$s) {
                throw new AdminActionException('This settlement no longer exists.');
            }
            if ($s->undone_at) {
                throw new AdminActionException('This settlement was already undone.');
            }
            $e = DB::table('batch_students')->where('id', $s->batch_student_id)->lockForUpdate()->first();
            if (!$e) {
                throw new AdminActionException('The enrolment for this settlement no longer exists.');
            }

            $before = ['payable' => (float) $e->payable, 'paid' => (float) $e->paid];
            $after = $s->kind === 'paid'
                ? ['payable' => $before['payable'], 'paid' => $before['paid'] - (float) $s->amount]
                : ['payable' => $before['payable'] + (float) $s->amount, 'paid' => $before['paid']];
            if ($after['paid'] < 0) {
                throw new AdminActionException('Undoing would make the paid amount negative; the enrolment was changed since.');
            }

            DB::table('batch_students')->where('id', $e->id)->update($after + [
                'updated_at' => Carbon::now(), 'updated_by' => Auth::id(),
            ]);
            DB::table('enrolment_settlements')->where('id', $s->id)->update([
                'undone_at' => Carbon::now(), 'undone_by' => Auth::id(),
            ]);
            ActivityLog::record('enrolment.settle_undo', 'batch_students', $e->id, $before, $after + ['settlement_id' => $s->id]);
        });
    }
}
