<?php

namespace App\Services\Admin;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * The one definition of each enrolment filter. The dashboard counts with it and the enrolment
 * list shows rows with it, so a tile's number is always the row count of the list it opens.
 *
 * "Active" matches PaymentService::hasActiveSubscription: approved and an end date in the future.
 */
class EnrolmentFilters
{
    const RECENT_DAYS = 30;
    const EXPIRING_DAYS = 7;

    const STATUSES = [
        'pending' => 'Pending',
        'active' => 'Active',
        'expiring' => 'Expiring in 7 days',
        'expired' => 'Subscription over',
        'approved' => 'Approved (any)',
        'rejected' => 'Rejected / deactivated',
    ];

    /** Normalised filters from request input; unknown values are dropped. */
    public static function fromInput(array $in)
    {
        $f = [];
        if (isset($in['status']) && isset(self::STATUSES[$in['status']])) {
            $f['status'] = $in['status'];
        }
        if (!empty($in['batch']) && ctype_digit((string) $in['batch'])) {
            $f['batch'] = (int) $in['batch'];
        }
        if (isset($in['age']) && in_array($in['age'], ['recent', 'older'], true)) {
            $f['age'] = $in['age'];
        }
        if (isset($in['q']) && trim((string) $in['q']) !== '') {
            $f['q'] = mb_substr(trim((string) $in['q']), 0, 100);
        }
        return $f;
    }

    /**
     * @param EloquentBuilder|QueryBuilder $query on batch_students
     */
    public static function apply($query, array $f, Carbon $now = null)
    {
        $now = $now ?: Carbon::now();
        $t = 'batch_students.';

        switch (isset($f['status']) ? $f['status'] : null) {
            case 'pending':
                $query->where($t . 'enroll_status', 0);
                break;
            case 'approved':
                $query->where($t . 'enroll_status', 1);
                break;
            case 'rejected':
                $query->where($t . 'enroll_status', 2);
                break;
            case 'active':
                $query->where($t . 'enroll_status', 1)->where($t . 'subscription_end', '>', $now);
                break;
            case 'expiring':
                $query->where($t . 'enroll_status', 1)
                    ->where($t . 'subscription_end', '>', $now)
                    ->where($t . 'subscription_end', '<=', $now->copy()->addDays(self::EXPIRING_DAYS));
                break;
            case 'expired':
                $query->where($t . 'enroll_status', 1)->where($t . 'subscription_end', '<=', $now);
                break;
        }

        if (isset($f['batch'])) {
            $query->where($t . 'batch_id', $f['batch']);
        }

        if (isset($f['age'])) {
            $cut = $now->copy()->subDays(self::RECENT_DAYS);
            $f['age'] === 'recent'
                ? $query->where($t . 'created_at', '>=', $cut)
                : $query->where(function ($w) use ($t, $cut) {
                    $w->where($t . 'created_at', '<', $cut)->orWhereNull($t . 'created_at');
                });
        }

        if (isset($f['q'])) {
            $ids = self::matchingStudents($f['q']);
            $query->whereIn($t . 'student_id', $ids);
        }

        return $query;
    }

    /** Student ids for a search (see studentSearch). */
    public static function matchingStudents($q)
    {
        return DB::table('students')->where(function ($w) use ($q) {
            self::studentSearch($w, $q);
        })->limit(2000)->pluck('id')->all();
    }

    /**
     * Search conditions on a students query: exact id, name or e-mail substring, or 4+ digits of
     * the mobile number (a +880 prefix is ignored). LIKE wildcards in $q are matched literally.
     */
    public static function studentSearch($w, $q)
    {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $digits = preg_replace('/^880?(?=1)/', '', preg_replace('/\D+/', '', $q));

        if (ctype_digit($q)) {
            $w->orWhere('students.id', (int) $q);
        }
        $w->orWhere('students.name', 'like', $like)->orWhere('students.email', 'like', $like);
        if (strlen($digits) >= 4) {
            $w->orWhere('students.mobile', 'like', '%' . $digits . '%');
        }
        return $w;
    }
}
