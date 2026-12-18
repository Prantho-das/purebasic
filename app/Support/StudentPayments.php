<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * A student's payments, newest first, for the Payment history tab of the profile.
 *
 * Two sources, so each payment shows once:
 *  - paidmembers: payment details the student sent (bKash personal, Nagad, bank…), waiting for an admin
 *    to approve or reject them (is_approve 0 / 1 / 2). Approving adds a history row without an amount.
 *  - batch_subscription_history rows with an amount: completed bKash checkouts and payments the office
 *    recorded (created_by is then an admin, not the student).
 * Rows without money (office access with amount 0) are not payments and are left out.
 */
class StudentPayments
{
    public static function for($studentId)
    {
        $plans = DB::table('memberships')->pluck('plan', 'id');
        $rows = [];

        $sent = DB::table('paidmembers')->where('student_id', $studentId)->where('amount', '>', 0)
            ->orderByDesc('id')->get(['id', 'batch_id', 'transaction', 'mar', 'amount', 'is_approve', 'created_at', 'approved_at']);
        foreach ($sent as $p) {
            $state = (int) $p->is_approve === 1 ? 'paid' : ((int) $p->is_approve === 2 ? 'rejected' : 'pending');
            $rows[] = [
                'date'      => $p->created_at,
                'course'    => $plans[$p->batch_id] ?? 'Course #' . $p->batch_id,
                'amount'    => (float) $p->amount,
                'method'    => self::method($p->mar),
                'reference' => trim((string) $p->transaction),
                'state'     => $state,
                'period'    => null,
            ];
        }

        $recorded = DB::table('batch_subscription_history as h')
            ->leftJoin('lecture_sheets as l', 'l.id', '=', 'h.case_id')
            ->where('h.student_id', $studentId)->where('h.paid', '>', 0)
            ->orderByDesc('h.id')
            ->get(['h.id', 'h.batch_id', 'h.case_id', 'h.reference_id', 'h.paid', 'h.created_by', 'h.created_at',
                   'h.subscription_start', 'h.subscription_end', 'l.title as case_title']);
        foreach ($recorded as $h) {
            $byOffice = $h->created_by && (int) $h->created_by !== (int) $studentId;
            $rows[] = [
                'date'      => $h->created_at,
                'course'    => $h->case_id ? ('Clinical case: ' . ($h->case_title ?: '#' . $h->case_id)) : ($plans[$h->batch_id] ?? 'Course #' . $h->batch_id),
                'amount'    => (float) $h->paid,
                'method'    => $byOffice ? 'Paid at office' : 'bKash',
                'reference' => trim((string) $h->reference_id),
                'state'     => 'paid',
                'period'    => $h->subscription_end ? [$h->subscription_start, $h->subscription_end] : null,
            ];
        }

        usort($rows, function ($a, $b) { return strcmp((string) $b['date'], (string) $a['date']); });

        $paid = array_filter($rows, function ($r) { return $r['state'] === 'paid'; });
        $pending = array_filter($rows, function ($r) { return $r['state'] === 'pending'; });

        return [
            'rows'    => $rows,
            'total'   => array_sum(array_column($paid, 'amount')),
            'count'   => count($paid),
            'pending' => count($pending),
            'pending_amount' => array_sum(array_column($pending, 'amount')),
        ];
    }

    /** "bkash merchant" → "bKash merchant", "City Bank" stays. */
    private static function method($mar)
    {
        $mar = trim((string) $mar);
        if ($mar === '') return 'Payment';
        if (strtolower($mar) === 'offline') return 'Paid at office';
        $mar = ucfirst($mar);
        return preg_replace('/\bbkash\b/i', 'bKash', $mar);
    }
}
