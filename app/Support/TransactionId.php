<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * One transaction ID pays once.
 *
 * A new payment may not reuse a transaction ID that another payment already
 * holds. The comparison ignores case and surrounding spaces. Payments an admin
 * removed (status 2) or rejected (is_approve 2) do not count, so a student can
 * send the same ID again after a rejection.
 *
 * This is a check on new submissions only: existing rows are never changed,
 * and there is no unique index because older rows already repeat IDs
 * (see /admin/payment-checks).
 */
class TransactionId
{
    const MESSAGE = 'This transaction ID has already been used for another payment. Check the ID in your bKash / Nagad / bank message and try again.';

    public static function clean($trx)
    {
        return trim((string) $trx);
    }

    /**
     * Is the ID already used by a live payment?
     *
     * @param  string     $trx
     * @param  array|null $except  ['student_id' => .., 'batch_id' => ..]: the
     *                             student's own row for that batch, which the
     *                             website form overwrites, is not a clash.
     */
    public static function taken($trx, array $except = null)
    {
        $trx = self::clean($trx);
        if ($trx === '') {
            return false;
        }

        $q = DB::table('paidmembers')
            ->whereRaw('LOWER(TRIM(`transaction`)) = ?', [mb_strtolower($trx)])
            ->where(function ($w) {
                $w->whereNull('status')->orWhere('status', '!=', 2);
            })
            ->where(function ($w) {
                $w->whereNull('is_approve')->orWhere('is_approve', '!=', 2);
            });

        if ($except) {
            $q->where(function ($w) use ($except) {
                $w->where('student_id', '!=', $except['student_id'])
                  ->orWhere('batch_id', '!=', $except['batch_id'])
                  ->orWhereNull('batch_id');
            });
        }

        return $q->exists();
    }

    /** A validation rule closure for Validator / $this->validate. */
    public static function rule(array $except = null)
    {
        return function ($attribute, $value, $fail) use ($except) {
            if (self::taken($value, $except)) {
                $fail(self::MESSAGE);
            }
        };
    }
}
