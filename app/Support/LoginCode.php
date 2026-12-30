<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The SMS / e-mail login code (OTP) a student types after their password.
 *
 * It can be turned off for everyone, for the students of chosen batches (while their enrolment
 * is running), or for one student (students.otp_required = 0, the switch on their admin page).
 * Only the password login skips it: registration still checks the phone number, and an account
 * without a password still needs the code, since it is then the only proof of who it is.
 */
class LoginCode
{
    const SETTING = 'login_code_enabled';          // '1' everyone gets a code (default), '0' nobody
    const BATCHES_SETTING = 'login_code_off_batches';   // JSON list of memberships.id

    public static function enabledForAll()
    {
        return (string) get_business_setting(self::SETTING, '1') !== '0';
    }

    public static function setEnabledForAll($on)
    {
        self::save(self::SETTING, $on ? '1' : '0');
    }

    /** Batches whose students log in without a code. */
    public static function offBatches()
    {
        $ids = get_business_setting(self::BATCHES_SETTING, []);   // the helper already decodes JSON
        $ids = is_string($ids) ? json_decode($ids, true) : $ids;
        return array_values(array_unique(array_map('intval', is_array($ids) ? $ids : [])));
    }

    public static function setOffBatches(array $ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        sort($ids);
        self::save(self::BATCHES_SETTING, json_encode($ids));
        return $ids;
    }

    /** Does this student need a code after their password? */
    public static function required($student)
    {
        return self::reason($student) === null;
    }

    /** Why no code is needed (a short sentence for admins), or null when one is. */
    public static function reason($student)
    {
        if (!self::enabledForAll()) {
            return 'Login codes are turned off for everyone.';
        }
        if (isset($student->otp_required) && (int) $student->otp_required === 0) {
            return 'Turned off for this student.';
        }
        $batches = self::offBatches();
        if ($batches) {
            $batch = DB::table('batch_students as bs')->join('memberships as m', 'm.id', '=', 'bs.batch_id')
                ->where('bs.student_id', $student->id)->where('bs.enroll_status', 1)
                ->where('bs.subscription_end', '>=', Carbon::today()->toDateString())
                ->whereIn('bs.batch_id', $batches)->value('m.plan');
            if ($batch) {
                return 'Turned off for students of ' . $batch . '.';
            }
        }
        return null;
    }

    private static function save($type, $value)
    {
        DB::table('business_settings')->updateOrInsert(['type' => $type], ['value' => $value, 'updated_at' => Carbon::now()]);
        Cache::forget('business_setting_' . $type);
    }
}
