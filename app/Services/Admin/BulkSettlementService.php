<?php

namespace App\Services\Admin;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Settle the full due of many old enrolments at once, in two steps:
 *  1. preview(): the exact rows the criteria select, with a fingerprint of (id, due) pairs;
 *  2. run():     recomputes the rows, refuses if the fingerprint differs (something changed since
 *                the preview), then settles every row not excluded, all in one transaction.
 * Every settlement carries the same bulk_id, so the whole bulk can be undone together.
 */
class BulkSettlementService
{
    const MAX_ROWS = 3000;

    private $single;

    public function __construct(SettlementService $single)
    {
        $this->single = $single;
    }

    /** Criteria from input; unknown values dropped. */
    public static function criteria(array $in)
    {
        $c = [
            'kind' => isset($in['kind']) && in_array($in['kind'], SettlementService::BULK_KINDS, true) ? $in['kind'] : null,
            'batch' => !empty($in['batch']) && ctype_digit((string) $in['batch']) ? (int) $in['batch'] : null,
            'sub' => isset($in['sub']) && in_array($in['sub'], ['over', 'running', 'any'], true) ? $in['sub'] : 'over',
            'before' => !empty($in['before']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['before']) ? $in['before'] : null,
            'q' => isset($in['q']) ? mb_substr(trim((string) $in['q']), 0, 100) : '',
        ];
        return $c;
    }

    /** The rows the criteria select: approved enrolments with a due, oldest first. */
    public function rows(array $c)
    {
        $now = Carbon::now();
        return DB::table('batch_students as bs')
            ->leftJoin('students as st', 'st.id', '=', 'bs.student_id')
            ->leftJoin('memberships as m', 'm.id', '=', 'bs.batch_id')
            ->where('bs.enroll_status', 1)
            ->whereRaw('bs.payable > bs.paid')
            ->when($c['batch'], function ($w) use ($c) {
                $w->where('bs.batch_id', $c['batch']);
            })
            ->when($c['sub'] === 'over', function ($w) use ($now) {
                $w->where(function ($x) use ($now) {
                    $x->whereNull('bs.subscription_end')->orWhere('bs.subscription_end', '<=', $now);
                });
            })
            ->when($c['sub'] === 'running', function ($w) use ($now) {
                $w->where('bs.subscription_end', '>', $now);
            })
            ->when($c['before'], function ($w) use ($c) {
                $w->where('bs.created_at', '<', $c['before'] . ' 00:00:00');
            })
            ->when($c['q'] !== '', function ($w) use ($c) {
                $w->whereIn('bs.student_id', EnrolmentFilters::matchingStudents($c['q']));
            })
            ->select('bs.id', 'bs.student_id', 'bs.payable', 'bs.paid', 'bs.created_at', 'bs.subscription_end', 'st.name', 'st.mobile', 'm.plan')
            ->selectRaw('round(bs.payable - bs.paid, 2) as due')
            ->orderBy('bs.created_at')->orderBy('bs.id')
            ->limit(self::MAX_ROWS + 1)
            ->get();
    }

    public static function fingerprint($rows)
    {
        $parts = [];
        foreach ($rows as $r) {
            $parts[] = $r->id . ':' . number_format((float) $r->due, 2, '.', '');
        }
        return hash('sha256', implode(',', $parts));
    }

    /**
     * @param array $excluded enrolment ids unticked in the preview
     * @return array ['bulk_id' => ..., 'count' => n, 'total' => amount]
     */
    public function run(array $c, $fingerprint, array $excluded, $receivedOn, $reference, $note)
    {
        if (!SettlementService::available()) {
            throw new AdminActionException('Settlements are not set up yet: run the database migration first.');
        }
        if (!$c['kind']) {
            throw new AdminActionException('Choose "paid" or "waived".');
        }

        return DB::transaction(function () use ($c, $fingerprint, $excluded, $receivedOn, $reference, $note) {
            $rows = $this->rows($c);
            if (count($rows) > self::MAX_ROWS) {
                throw new AdminActionException('More than ' . self::MAX_ROWS . ' rows: narrow the criteria.');
            }
            if (!hash_equals(self::fingerprint($rows), (string) $fingerprint)) {
                throw new AdminActionException('The list changed since the preview (a payment or settlement came in). Preview again.');
            }

            $excluded = array_flip(array_map('intval', $excluded));
            $bulkId = (string) Str::uuid();
            $count = 0;
            $total = 0.0;
            foreach ($rows as $r) {
                if (isset($excluded[(int) $r->id])) {
                    continue;
                }
                $this->single->settle($r->id, $c['kind'], (float) $r->due, $receivedOn, $reference, $note, $bulkId);
                $count++;
                $total += (float) $r->due;
            }
            if ($count === 0) {
                throw new AdminActionException('No rows left to settle.');
            }

            ActivityLog::record('enrolment.settle_bulk', 'enrolment_settlements', null, null,
                ['bulk_id' => $bulkId, 'kind' => $c['kind'], 'count' => $count, 'total' => $total, 'criteria' => $c]);

            return ['bulk_id' => $bulkId, 'count' => $count, 'total' => $total];
        });
    }

    /** Undo every settlement of one bulk that is not undone yet; all or nothing. */
    public function undo($bulkId)
    {
        return DB::transaction(function () use ($bulkId) {
            $ids = DB::table('enrolment_settlements')->where('bulk_id', $bulkId)->whereNull('undone_at')->orderBy('id', 'desc')->pluck('id');
            if ($ids->isEmpty()) {
                throw new AdminActionException('Nothing left to undo in this bulk.');
            }
            foreach ($ids as $id) {
                $this->single->undo($id);
            }
            ActivityLog::record('enrolment.settle_bulk_undo', 'enrolment_settlements', null, null, ['bulk_id' => $bulkId, 'count' => $ids->count()]);
            return $ids->count();
        });
    }
}
