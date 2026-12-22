<?php

namespace App\Services\Admin;

use App\BatchStudent;
use App\BatchSubscriptionHistory;
use App\Membership;
use App\Paidmember;
use App\Student;
use App\Support\EnrolmentConfirmation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The one place where a manual payment (paidmembers row) is approved or rejected.
 * Both the "Payment Info" screen and the older "Paid member" screen use it.
 */
class PaymentService
{
    const PENDING = 0;
    const APPROVED = 1;
    const REJECTED = 2;

    const LOG_PAYMENT = ['is_approve', 'amount', 'approved_at', 'status'];
    const LOG_ENROLMENT = ['enroll_status', 'paid', 'subscription_start', 'subscription_end'];

    /**
     * Approve a payment: adds its amount to the enrolment, activates the enrolment and,
     * when the student has no running subscription, starts one. Runs in one transaction
     * with the rows locked, so a double click cannot add the amount twice.
     *
     * @return array ['payment' => Paidmember, 'notified' => bool]
     * @throws AdminActionException
     */
    public function approve($paymentId)
    {
        $payment = DB::transaction(function () use ($paymentId) {
            $payment = Paidmember::where('id', $paymentId)->lockForUpdate()->first();
            if (!$payment) {
                throw new AdminActionException('This payment no longer exists.');
            }
            if ((int) $payment->is_approve === self::APPROVED) {
                throw new AdminActionException('This payment is already approved.');
            }

            // Latest enrolment row for this student and batch (older duplicates exist).
            $enrolment = BatchStudent::where('student_id', $payment->student_id)
                ->where('batch_id', $payment->batch_id)
                ->latest('id')
                ->lockForUpdate()
                ->first();
            if (!$enrolment) {
                throw new AdminActionException('The student has no enrolment in this batch, so the payment cannot be applied.');
            }

            $batch = Membership::find($payment->batch_id);
            if (!$batch) {
                throw new AdminActionException('The batch for this payment no longer exists.');
            }

            $paymentBefore = ActivityLog::snapshot($payment, self::LOG_PAYMENT);
            $enrolmentBefore = ActivityLog::snapshot($enrolment, self::LOG_ENROLMENT);
            $now = date('Y-m-d H:i:s');

            if (!self::hasActiveSubscription($enrolment)) {
                $start = $now;
                $end = self::accessEnd($payment, $batch, $start);

                $history = new BatchSubscriptionHistory();
                $history->reference_id = $enrolment->id;
                $history->batch_id = $payment->batch_id;
                $history->student_id = $payment->student_id;
                $history->fees = $enrolment->fees;
                $history->payable = $enrolment->payable;
                $history->enroll_at = $enrolment->enroll_at;
                $history->subscription_start = $start;
                $history->subscription_end = $end;
                $history->enroll_status = 1;
                $history->status = 1;
                $history->created_at = $now;
                $history->created_by = Auth::id();
                $history->save();

                $enrolment->subscription_start = $start;
                $enrolment->subscription_end = $end;
            }

            $enrolment->enroll_status = 1;
            $enrolment->paid = (float) $enrolment->paid + (float) $payment->amount;
            $enrolment->updated_at = $now;
            $enrolment->updated_by = Auth::id();
            $enrolment->save();

            $payment->is_approve = self::APPROVED;
            $payment->approved_at = $now;
            $payment->save();

            ActivityLog::record('payment.approve', 'paidmembers', $payment->id, $paymentBefore, ActivityLog::snapshot($payment, self::LOG_PAYMENT));
            ActivityLog::record('enrolment.payment_applied', 'batch_students', $enrolment->id, $enrolmentBefore, ActivityLog::snapshot($enrolment, self::LOG_ENROLMENT));

            return $payment;
        });

        return ['payment' => $payment, 'notified' => $this->notifyApproved($payment)];
    }

    /** @throws AdminActionException */
    public function reject($paymentId)
    {
        return DB::transaction(function () use ($paymentId) {
            $payment = Paidmember::where('id', $paymentId)->lockForUpdate()->first();
            if (!$payment) {
                throw new AdminActionException('This payment no longer exists.');
            }
            if ((int) $payment->is_approve === self::APPROVED) {
                throw new AdminActionException('This payment is already approved and has been added to the enrolment, so it cannot be rejected here.');
            }

            $before = ActivityLog::snapshot($payment, self::LOG_PAYMENT);
            $payment->is_approve = self::REJECTED;
            $payment->save();
            ActivityLog::record('payment.reject', 'paidmembers', $payment->id, $before, ActivityLog::snapshot($payment, self::LOG_PAYMENT));

            return $payment;
        });
    }

    /**
     * Hide a payment record from the lists (status 2, the existing "removed" value).
     * The row and the student account are kept.
     *
     * @throws AdminActionException
     */
    public function archive($paymentId)
    {
        return DB::transaction(function () use ($paymentId) {
            $payment = Paidmember::where('id', $paymentId)->lockForUpdate()->first();
            if (!$payment) {
                throw new AdminActionException('This payment no longer exists.');
            }
            $before = ActivityLog::snapshot($payment, self::LOG_PAYMENT);
            $payment->status = 2;
            $payment->save();
            ActivityLog::record('payment.archive', 'paidmembers', $payment->id, $before, ActivityLog::snapshot($payment, self::LOG_PAYMENT));

            return $payment;
        });
    }

    /** A subscription is running when it has an end date in the future. */
    /**
     * When access ends if this payment starts it: the package the student paid for (sub_id), as the
     * bKash checkout and manual enrolment do: its fixed end date, else its length in days. Without a
     * package of this batch: the batch's subscription days (365 when not set).
     */
    public static function accessEnd($payment, $batch, $start)
    {
        $package = $payment->sub_id ? DB::table('batch_duration')->where('bd_id', $payment->sub_id)->first() : null;
        if ($package && (string) $package->bd_batch_id === (string) $payment->batch_id) {
            if (!empty($package->subscription_end) && $package->subscription_end > $start) {
                return date('Y-m-d H:i:s', strtotime($package->subscription_end));
            }
            if ((int) $package->bd_duration > 0) {
                return date('Y-m-d H:i:s', strtotime('+' . (int) $package->bd_duration . ' day', strtotime($start)));
            }
        }
        $days = (int) $batch->subscription_days > 0 ? (int) $batch->subscription_days : 365;
        return date('Y-m-d H:i:s', strtotime("+{$days} day", strtotime($start)));
    }

    public static function hasActiveSubscription($enrolment)
    {
        return !empty($enrolment->subscription_end)
            && strtotime($enrolment->subscription_end) !== false
            && $enrolment->subscription_end > date('Y-m-d H:i:s');
    }

    /** Sends the enrolment confirmation, by SMS (Bangladesh) or e-mail. A failure never undoes the approval. */
    private function notifyApproved(Paidmember $payment)
    {
        $enrolmentId = BatchStudent::where('student_id', $payment->student_id)->where('batch_id', $payment->batch_id)
            ->latest('id')->value('id');
        $amount = (float) $payment->amount;
        $prefix = 'Your payment of Tk ' . ($amount == floor($amount) ? number_format($amount) : number_format($amount, 2)) . ' is approved.';
        return $enrolmentId ? EnrolmentConfirmation::send($enrolmentId, $prefix) : false;
    }
}
