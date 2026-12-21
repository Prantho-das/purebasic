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
        return self::attempt($enrolmentId, $prefix)['ok'];
    }

    /**
     * Send and say what happened: ['ok' => bool, 'channel' => sms|email|null, 'error' => reason or null].
     * Every real attempt is written to enrolment_notices; an enrolment that cannot get the message is not.
     */
    public static function attempt($enrolmentId, $prefix = '')
    {
        $enrolment = DB::table('batch_students')->where('id', $enrolmentId)->first();
        $student = $enrolment ? DB::table('students')->where('id', $enrolment->student_id)->first() : null;
        if (!$enrolment || !$student) {
            return ['ok' => false, 'channel' => null, 'error' => 'Enrolment or student not found.'];
        }
        if ((int) $enrolment->enroll_status !== 1) {
            return ['ok' => false, 'channel' => null, 'error' => 'The enrolment is not approved.'];
        }
        $text = self::message($enrolment, $prefix);
        if (!$text) {
            return ['ok' => false, 'channel' => null, 'error' => 'The subscription has ended.'];
        }
        $channel = self::channel($student);
        if (!$channel) {
            return ['ok' => false, 'channel' => null, 'error' => 'No mobile number or e-mail.'];
        }

        $error = null;
        try {
            if ($channel === 'sms') {
                $reply = app(Otp::class)->sendMessage($student->mobile, $text);
                // The gateway answers {"status":"SUCCESS",...}; anything else (or no answer) is a failure.
                $json = is_string($reply) ? json_decode($reply, true) : null;
                if ($reply !== null && strtoupper((string) data_get($json, 'status')) !== 'SUCCESS') {
                    $error = 'SMS refused: ' . (data_get($json, 'error_message') ?: ($reply === false ? 'no answer from the SMS service' : 'unknown reply'));
                    Log::warning('Enrolment confirmation SMS refused', ['enrolment' => $enrolmentId, 'reply' => is_string($reply) ? substr($reply, 0, 500) : $reply]);
                }
            } else {
                Mail::send('website.mail.message', ['msg' => $text, 'name' => $student->name], function ($mail) use ($student) {
                    $mail->from('contact@purebasic.com.bd');
                    $mail->to($student->email)->subject('Purebasic Enrolment Confirmation');
                });
            }
        } catch (\Throwable $e) {
            $error = ($channel === 'sms' ? 'SMS' : 'E-mail') . ' failed: ' . $e->getMessage();
            Log::warning('Enrolment confirmation failed', ['enrolment' => $enrolmentId, 'error' => $e->getMessage()]);
        }

        try {
            DB::table('enrolment_notices')->insert([
                'enrolment_id' => $enrolment->id, 'student_id' => $student->id, 'batch_id' => $enrolment->batch_id,
                'channel' => $channel, 'ok' => $error === null, 'error' => $error ? mb_substr($error, 0, 255) : null,
                'sent_by' => \Illuminate\Support\Facades\Auth::id(), 'created_at' => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Enrolment confirmation could not be logged', ['enrolment' => $enrolmentId, 'error' => $e->getMessage()]);
        }
        return ['ok' => $error === null, 'channel' => $channel, 'error' => $error];
    }

    /** How this student gets the message: sms, email or null (neither). */
    public static function channel($student)
    {
        if (self::bySms($student)) {
            return 'sms';
        }
        return !empty($student->email) ? 'email' : null;
    }

    /** The latest attempt per enrolment id: [id => row]. */
    public static function lastSent(array $enrolmentIds)
    {
        $out = [];
        foreach (array_chunk($enrolmentIds, 1000) as $ids) {
            foreach (DB::table('enrolment_notices')->whereIn('enrolment_id', $ids)->orderBy('id')->get() as $r) {
                $out[$r->enrolment_id] = $r;   // later rows overwrite: the last one wins
            }
        }
        return $out;
    }
}
