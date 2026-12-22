<?php

namespace App\Services\Admin;

use Illuminate\Support\Facades\DB;

/**
 * Manual payment submissions (paidmembers): one definition of each list filter, used for the rows
 * and for the tab counts. status 1 = current, 2 = removed (archived); is_approve 0/1/2.
 */
class PaymentFilters
{
    const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'removed' => 'Removed',
    ];

    public static function fromInput(array $in)
    {
        $f = [];
        if (isset($in['status']) && isset(self::STATUSES[$in['status']])) {
            $f['status'] = $in['status'];
        }
        if (!empty($in['batch']) && ctype_digit((string) $in['batch'])) {
            $f['batch'] = (int) $in['batch'];
        }
        if (isset($in['q']) && trim((string) $in['q']) !== '') {
            $f['q'] = mb_substr(trim((string) $in['q']), 0, 100);
        }
        return $f;
    }

    /** Base query on paidmembers as "p". */
    public static function query(array $f)
    {
        $q = DB::table('paidmembers as p');

        switch (isset($f['status']) ? $f['status'] : null) {
            case 'pending':
                $q->where('p.status', 1)->where('p.is_approve', 0);
                break;
            case 'approved':
                $q->where('p.status', 1)->where('p.is_approve', 1);
                break;
            case 'rejected':
                $q->where('p.status', 1)->where('p.is_approve', 2);
                break;
            case 'removed':
                $q->where('p.status', 2);
                break;
            default:
                $q->where('p.status', 1);   // "All" = everything not removed
        }

        if (isset($f['batch'])) {
            $q->where('p.batch_id', $f['batch']);
        }
        if (isset($f['q'])) {
            $term = $f['q'];
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $ids = EnrolmentFilters::matchingStudents($term);
            $q->where(function ($w) use ($ids, $like) {
                $w->whereIn('p.student_id', $ids)->orWhere('p.transaction', 'like', $like);
            });
        }
        return $q;
    }

    /** Rows for the list, with student, batch, plan and the enrolment approval would use. */
    public static function rows(array $f)
    {
        return self::query($f)
            ->leftJoin('students as st', 'st.id', '=', 'p.student_id')
            ->leftJoin('memberships as m', 'm.id', '=', 'p.batch_id')
            ->leftJoin('batch_duration as bd', 'bd.bd_id', '=', 'p.sub_id')
            ->select('p.id', 'p.student_id', 'p.batch_id', 'p.amount', 'p.mar', 'p.transaction', 'p.is_approve',
                'p.status', 'p.created_at', 'p.approved_at', 'st.name', 'st.mobile', 'm.plan', 'bd.bd_duration', 'bd.subscription_end as bd_end')
            // Approved a day or more before it was "submitted": the old website form overwrote an approved row
            // with a new payment, which then looked approved without anyone checking it.
            ->selectRaw('(p.is_approve = 1 and p.approved_at is not null and p.created_at > p.approved_at + interval 1 day) as overwritten')
            // Same lookup as PaymentService::approve: the latest enrolment for this student and batch.
            ->selectRaw('(select b.id from batch_students b where b.student_id = p.student_id and b.batch_id = p.batch_id order by b.id desc limit 1) as enrolment_id')
            ->selectRaw('(select b.payable - b.paid from batch_students b where b.student_id = p.student_id and b.batch_id = p.batch_id order by b.id desc limit 1) as enrolment_due')
            ->orderBy('p.id', 'desc');
    }
}
