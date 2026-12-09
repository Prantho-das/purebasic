<?php

namespace App\Services\Admin;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Numbers for the admin dashboard, read live on every load (no cache: approval counts must not be
 * stale). Every count goes through EnrolmentFilters, so it matches the list each tile links to.
 * Money totals are not shown until the owner confirms which column is "money received"
 * (docs/admin-audit/ADMIN-DASHBOARD-DESIGN.md §3).
 */
class DashboardStats
{
    const OVERDUE_DAYS = 2;   // a pending request older than this is flagged
    const WEEKS = 12;

    private $now;

    public function __construct(Carbon $now = null)
    {
        $this->now = $now ?: Carbon::now();
    }

    public function count(array $filters)
    {
        return EnrolmentFilters::apply(DB::table('batch_students'), $filters, $this->now)->count();
    }

    public function summary()
    {
        $now = $this->now;
        $recent = EnrolmentFilters::RECENT_DAYS;

        $oldestPending = EnrolmentFilters::apply(DB::table('batch_students'), ['status' => 'pending', 'age' => 'recent'], $now)
            ->min('created_at');

        return [
            'pending' => $this->count(['status' => 'pending', 'age' => 'recent']),
            'pending_older' => $this->count(['status' => 'pending', 'age' => 'older']),
            'pending_oldest_days' => $oldestPending ? Carbon::parse($oldestPending)->diffInDays($now) : null,
            'active' => $this->count(['status' => 'active']),
            'active_students' => EnrolmentFilters::apply(DB::table('batch_students'), ['status' => 'active'], $now)
                ->distinct()->count('student_id'),
            'expiring' => $this->count(['status' => 'expiring']),
            'new' => $this->count(['age' => 'recent']),
            'new_previous' => DB::table('batch_students')
                ->where('created_at', '>=', $now->copy()->subDays(2 * $recent))
                ->where('created_at', '<', $now->copy()->subDays($recent))
                ->count(),
        ];
    }

    /** New enrolment requests per week, oldest first; the last week is the current, unfinished one. */
    public function weekly()
    {
        $start = $this->now->copy()->startOfWeek()->subWeeks(self::WEEKS - 1);
        $rows = DB::table('batch_students')
            ->where('created_at', '>=', $start)
            ->where('created_at', '<=', $this->now)
            ->pluck('created_at');

        $weeks = [];
        for ($i = 0; $i < self::WEEKS; $i++) {
            $from = $start->copy()->addWeeks($i);
            $weeks[$from->toDateString()] = ['from' => $from, 'count' => 0, 'current' => $i === self::WEEKS - 1];
        }
        foreach ($rows as $created) {
            $key = Carbon::parse($created)->startOfWeek()->toDateString();
            if (isset($weeks[$key])) {
                $weeks[$key]['count']++;
            }
        }
        return array_values($weeks);
    }

    /**
     * Per batch: active, pending (last 30 days), new (last 30 days), approved in total.
     * Only batches with something current, unless $all.
     */
    public function batches($all = false)
    {
        $now = $this->now;
        $cut = $now->copy()->subDays(EnrolmentFilters::RECENT_DAYS);
        $soon = $now->copy()->addDays(EnrolmentFilters::EXPIRING_DAYS);

        $counts = DB::table('batch_students')
            ->selectRaw('batch_id,
                SUM(enroll_status = 1 AND subscription_end > ?) AS active,
                SUM(enroll_status = 1 AND subscription_end > ? AND subscription_end <= ?) AS expiring,
                SUM(enroll_status = 0 AND created_at >= ?) AS pending,
                SUM(created_at >= ?) AS new_recent,
                SUM(enroll_status = 1) AS approved', [$now, $now, $soon, $cut, $cut])
            ->groupBy('batch_id')
            ->get()
            ->keyBy('batch_id');

        $rows = [];
        foreach (DB::table('memberships')->orderBy('id', 'desc')->get(['id', 'plan']) as $m) {
            $c = isset($counts[$m->id]) ? $counts[$m->id] : null;
            $row = [
                'id' => $m->id,
                'name' => $m->plan,
                'active' => $c ? (int) $c->active : 0,
                'expiring' => $c ? (int) $c->expiring : 0,
                'pending' => $c ? (int) $c->pending : 0,
                'new' => $c ? (int) $c->new_recent : 0,
                'approved' => $c ? (int) $c->approved : 0,
            ];
            if ($all || $row['active'] || $row['pending'] || $row['new']) {
                $rows[] = $row;
            }
        }
        usort($rows, function ($a, $b) {
            return [$b['pending'], $b['active'], $b['new']] <=> [$a['pending'], $a['active'], $a['new']];
        });
        return $rows;
    }
}
