<?php

namespace App\Support;

use App\Batchpackage;
use App\Otp\Otp;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The message a student gets when an enrolment becomes active:
 * "(PURE BASIC) Your subscription for 66th Online Post Graduation Batch is activated for next 230 days. Join Whatsapp group for your batch
 *  https://chat.whatsapp.com/..."
 * By SMS for students in Bangladesh, else by e-mail. A failure is logged and never undoes the enrolment.
 */
class EnrolmentConfirmation
{
    const BRAND = '(PURE BASIC)';

    /** The text for an enrolment row (batch_students), or null when it is not an active subscription. */
    public static function message($enrolment, $prefix = '')
    {
        if (!$enrolment || (int) $enrolment->enroll_status !== 1) {
            return null;
        }
        $batch = DB::table('memberships')->where('id', $enrolment->batch_id)->first();
        $name = $batch ? Batchpackage::tidy($batch->plan) : '';
        if ($name === '') {
            $name = 'your course';
        }

        $days = self::daysLeft($enrolment);
        if ($days === 0) {
            return null; // Already over: nothing to confirm.
        }
        // The SMS gateway's non-masking sender only accepts messages that start with the brand name.
        $text = trim(self::BRAND . ' ' . (trim($prefix) !== '' ? trim($prefix) . ' ' : '') . 'Your subscription for ' . $name . ' is activated'
            . ($days ? ' for next ' . $days . ' ' . ($days === 1 ? 'day' : 'days') : '') . '.');

        $link = self::groupLink($enrolment->batch_id);
        if ($link) {
            $text .= ' Join ' . (stripos($link, 'whatsapp') !== false ? 'Whatsapp' : 'the') . ' group for your batch' . "\n" . $link;
        }
        return $text;
    }

    /** Whole days from today (or the start date, if later) to the end date; null without an end date, 0 if it has passed. */
    public static function daysLeft($enrolment)
    {
        if (empty($enrolment->subscription_end) || strtotime($enrolment->subscription_end) === false) {
            return null;
        }
        $end = Carbon::parse($enrolment->subscription_end)->startOfDay();
        $from = Carbon::today();
        if (!empty($enrolment->subscription_start) && strtotime($enrolment->subscription_start) !== false) {
            $from = $from->max(Carbon::parse($enrolment->subscription_start)->startOfDay());
        }
        return $end->gt($from) ? $from->diffInDays($end) : 0;
    }

    /** The batch's discussion group link (Batch package → Discussion group), newest package first. */
    public static function groupLink($batchId)
    {
        foreach (DB::table('batchpackages')->where('batch_id', $batchId)->orderBy('id', 'desc')->pluck('fild_6') as $value) {
            if ($link = Batchpackage::webLink($value)) {
                return $link;
            }
        }
        return null;
    }

    /** SMS for students in Bangladesh. The country is Bangladesh by default: an account without one counts too. */
    public static function bySms($student)
    {
        $country = trim((string) $student->country);
        return trim((string) $student->mobile) !== '' && ($country === '' || strcasecmp($country, 'Bangladesh') === 0);
    }

    /**
     * Send the message for this enrolment id. $prefix goes in front (e.g. "Your payment of Tk 500 is approved.").
     *
     * @return bool whether a message went out
     */
    public static function send($enrolmentId, $prefix = '')
    {
        try {
            $enrolment = DB::table('batch_students')->where('id', $enrolmentId)->first();
            $text = self::message($enrolment, $prefix);
            $student = $enrolment ? DB::table('students')->where('id', $enrolment->student_id)->first() : null;
            if (!$text || !$student) {
                return false;
            }

            if (self::bySms($student)) {
                $reply = app(Otp::class)->sendMessage($student->mobile, $text);
                // The gateway answers {"status":"SUCCESS",...}; anything else (or no answer) is a failure.
                $status = is_string($reply) ? strtoupper((string) data_get(json_decode($reply, true), 'status')) : null;
                if ($reply !== null && $status !== 'SUCCESS') {
                    Log::warning('Enrolment confirmation SMS refused', ['enrolment' => $enrolmentId, 'reply' => is_string($reply) ? substr($reply, 0, 500) : $reply]);
                    return false;
                }
            } elseif (!empty($student->email)) {
                Mail::send('website.mail.message', ['msg' => $text, 'name' => $student->name], function ($mail) use ($student) {
                    $mail->from('contact@purebasic.com.bd');
                    $mail->to($student->email)->subject('Purebasic Enrolment Confirmation');
                });
            } else {
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            Log::warning('Enrolment confirmation failed', ['enrolment' => $enrolmentId, 'error' => $e->getMessage()]);
            return false;
        }
    }
}
