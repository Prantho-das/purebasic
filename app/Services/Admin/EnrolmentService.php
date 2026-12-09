<?php

namespace App\Services\Admin;

use App\BatchStudent;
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
}
