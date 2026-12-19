<?php

namespace App\Services\Admin;

use App\BatchStudent;
use App\Support\TransactionId;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Enrolment status changes from the admin panel (0 pending, 1 approved/active, 2 rejected/blocked). */
class EnrolmentService
{
    const ACTIONS = [
        'approve' => [1, 'Enrolment approved.'],
        'activate' => [1, 'Enrolment activated.'],
        'reject' => [2, 'Enrolment rejected.'],
        'deactivate' => [2, 'Enrolment deactivated.'],
    ];

    /**
     * @return string message for the admin
     * @throws AdminActionException
     */
    public function change($enrolmentId, $action)
    {
        if (!isset(self::ACTIONS[$action])) {
            throw new AdminActionException('Unknown action.');
        }
        list($status, $message) = self::ACTIONS[$action];

        DB::transaction(function () use ($enrolmentId, $status, $action) {
            $enrolment = BatchStudent::where('id', $enrolmentId)->lockForUpdate()->first();
            if (!$enrolment) {
                throw new AdminActionException('This enrolment no longer exists.');
            }
            $before = ActivityLog::snapshot($enrolment, ['enroll_status']);
            $enrolment->enroll_status = $status;
            $enrolment->updated_at = date('Y-m-d H:i:s');
            $enrolment->updated_by = Auth::id();
            $enrolment->save();
            ActivityLog::record('enrolment.' . $action, 'batch_students', $enrolment->id, $before, ['enroll_status' => $status]);
        });

        return $message;
    }

    const LOGGED = ['fees', 'payable', 'paid', 'subscription_start', 'subscription_end', 'enroll_status', 'reference'];

    /**
     * Enrol a student by hand. $d: batch_id, start, end (Y-m-d), payable, due, reference, paid_on (Y-m-d), enroll_status,
     * bd_id (the course duration bought, optional).
     * The money already received also becomes a renewal-history row dated paid_on, so it shows in the
     * student's payments and counts as income on the day it was received.
     *
     * @return int the enrolment id
     * @throws AdminActionException
     */
    public function create($studentId, array $d)
    {
        return DB::transaction(function () use ($studentId, $d) {
            // The student row is locked so two admins can't enrol the same student twice at once.
            if (!DB::table('students')->where('id', $studentId)->lockForUpdate()->first()) {
                throw new AdminActionException('Student not found.');
            }
            if (BatchStudent::where('student_id', $studentId)->where('batch_id', $d['batch_id'])->exists()) {
                throw new AdminActionException('This student already has an enrolment in this batch. Edit that enrolment instead.');
            }
            $reference = TransactionId::clean($d['reference']);
            $this->checkReference($reference, $studentId, $d['batch_id']);
            $reference = $reference === '' ? null : $reference;

            $now = Carbon::now();
            $start = Carbon::parse($d['start'])->startOfDay();
            $end = Carbon::parse($d['end'] ?: $d['start'])->endOfDay();
            $paid = round((float) $d['payable'] - (float) $d['due'], 2);
            $shared = [
                'student_id' => $studentId, 'batch_id' => $d['batch_id'],
                'fees' => $d['payable'], 'payable' => $d['payable'], 'paid' => $paid,
                'subscription_start' => $start->toDateTimeString(),
                'subscription_end' => $d['end'] ? $end->toDateTimeString() : null,
                'enroll_status' => $d['enroll_status'], 'status' => 1,
                'updated_at' => $now->toDateTimeString(), 'created_by' => Auth::id(),
            ];

            $id = DB::table('batch_students')->insertGetId($shared + [
                'bd_id' => $d['bd_id'] ?? null, 'reference' => $reference, 'enroll_at' => $start->toDateTimeString(),
                'created_at' => $now->toDateTimeString(), 'updated_by' => Auth::id(),
            ]);
            if ($paid > 0) {
                $received = empty($d['paid_on']) || $d['paid_on'] === $now->toDateString() ? $now : Carbon::parse($d['paid_on']);
                DB::table('batch_subscription_history')->insert($shared + [
                    'reference_id' => $reference, 'created_at' => $received->toDateTimeString(),
                ]);
            }

            ActivityLog::record('enrolment.create', 'batch_students', $id, null, BatchStudent::find($id)->only(self::LOGGED));
            return $id;
        });
    }

    /**
     * Correct an enrolment's details. Only what differs from the saved value is written: an unchanged date
     * keeps its time of day, and unchanged money keeps an overpaid amount. Like a settlement, a money
     * correction adds no history row.
     *
     * @throws AdminActionException
     */
    public function updateDetails($enrolmentId, array $d)
    {
        DB::transaction(function () use ($enrolmentId, $d) {
            $e = BatchStudent::where('id', $enrolmentId)->lockForUpdate()->first();
            if (!$e) {
                throw new AdminActionException('This enrolment no longer exists.');
            }
            $now = self::formValues($e);
            $set = [];

            if ((string) $d['start'] !== (string) $now['start']) {
                $set['subscription_start'] = $d['start'] ? Carbon::parse($d['start'])->startOfDay()->toDateTimeString() : null;
            }
            if ((string) $d['end'] !== (string) $now['end']) {
                $set['subscription_end'] = $d['end'] ? Carbon::parse($d['end'])->endOfDay()->toDateTimeString() : null;
            }
            if (abs($d['payable'] - $now['payable']) > 0.001 || abs($d['due'] - $now['due']) > 0.001) {
                $set['payable'] = round((float) $d['payable'], 2);
                $set['paid'] = round((float) $d['payable'] - (float) $d['due'], 2);
            }
            if ((int) $d['enroll_status'] !== (int) $e->enroll_status) {
                $set['enroll_status'] = (int) $d['enroll_status'];
            }
            $reference = TransactionId::clean($d['reference']);
            $old = TransactionId::clean($e->reference);
            if ($reference !== $old) {
                $this->checkReference($reference, $e->student_id, $e->batch_id);
                $set['reference'] = $reference === '' ? null : $reference;
            }
            if (!$set) {
                return;
            }

            $before = $e->only(self::LOGGED);
            DB::table('batch_students')->where('id', $e->id)->update($set + [
                'updated_at' => Carbon::now()->toDateTimeString(), 'updated_by' => Auth::id(),
            ]);

            // The latest payment line carries the same ID: correct it too, unless it belongs to another payment.
            if (array_key_exists('reference', $set)) {
                $h = DB::table('batch_subscription_history')->where('student_id', $e->student_id)
                    ->where('batch_id', $e->batch_id)->orderBy('id', 'desc')->first();
                if ($h && TransactionId::clean($h->reference_id) === $old) {
                    DB::table('batch_subscription_history')->where('id', $h->id)->update(['reference_id' => $set['reference']]);
                }
            }
            ActivityLog::record('enrolment.update', 'batch_students', $e->id, $before, $set + $before);
        });
    }

    /** An enrolment as the details form shows it: dates as Y-m-d (null if unset), money as numbers. */
    public static function formValues($e)
    {
        $day = function ($v) {
            return $v && strpos((string) $v, '0000') !== 0 ? Carbon::parse($v)->toDateString() : null;
        };
        return [
            'start' => $day($e->subscription_start),
            'end' => $day($e->subscription_end),
            'payable' => (float) $e->payable,
            'due' => max(0, round((float) $e->payable - (float) $e->paid, 2)),
        ];
    }

    private function checkReference($reference, $studentId, $batchId)
    {
        if ($problem = TransactionId::enrolmentProblem($reference, $studentId, $batchId)) {
            throw new AdminActionException($problem);
        }
    }
}
