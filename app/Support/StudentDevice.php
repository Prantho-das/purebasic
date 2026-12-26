<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A limited number of devices per student (business setting student_device_limit, default 2).
 * A device is a browser, known by a long-lived cookie.
 *  - The first devices a student signs in from, up to the limit, become their allowed devices.
 *  - Another device is refused while all slots are taken; the attempt is kept so an admin can allow it.
 *  - An admin can block a device (never allowed), unblock it, allow it (the least recently used allowed
 *    device makes room when all slots are taken), or free the slots so the next devices become allowed.
 * The rule can be turned off (business setting student_one_device): then every device may sign in.
 */
class StudentDevice
{
    const COOKIE = 'pb_device';
    const SETTING = 'student_one_device';
    const LIMIT_SETTING = 'student_device_limit';
    const DEFAULT_LIMIT = 2;
    const MAX_LIMIT = 5;
    const ALLOWED = 'allowed';
    const OTHER = 'other';
    const BLOCKED = 'blocked';
    const HELP = 'WhatsApp +88 01638885050';

    public static function enabled()
    {
        return (string) get_business_setting(self::SETTING, '1') === '1';
    }

    public static function setEnabled($on)
    {
        DB::table('business_settings')->updateOrInsert(['type' => self::SETTING], ['value' => $on ? '1' : '0', 'updated_at' => Carbon::now()]);
        Cache::forget('business_setting_' . self::SETTING);
    }

    /** How many devices each student may use (1–MAX_LIMIT). */
    public static function limit()
    {
        $n = (int) get_business_setting(self::LIMIT_SETTING, (string) self::DEFAULT_LIMIT);
        return $n >= 1 && $n <= self::MAX_LIMIT ? $n : self::DEFAULT_LIMIT;
    }

    public static function setLimit($n)
    {
        $n = max(1, min(self::MAX_LIMIT, (int) $n));
        DB::table('business_settings')->updateOrInsert(['type' => self::LIMIT_SETTING], ['value' => (string) $n, 'updated_at' => Carbon::now()]);
        Cache::forget('business_setting_' . self::LIMIT_SETTING);
        return $n;
    }

    /** "1 device" / "2 devices" */
    public static function limitText($n = null)
    {
        $n = $n ?: self::limit();
        return $n . ' ' . str_plural('device', $n);
    }

    private static function allowedCount($studentId)
    {
        return DB::table('student_devices')->where('student_id', $studentId)->where('status', self::ALLOWED)->count();
    }

    /** What a refused device is told. */
    public static function fullMessage()
    {
        $n = self::limit();
        return ($n === 1
                ? 'Your account is already used on another device. One device is allowed per student. '
                : 'Your account is already used on ' . $n . ' devices. Up to ' . $n . ' devices are allowed per student. ')
            . 'To use this device instead, contact us: ' . self::HELP . '.';
    }

    /** Did this request bring a device key (the browser has been here before)? */
    public static function presented(Request $request)
    {
        return (bool) preg_match('/^[A-Za-z0-9]{40}$/', (string) $request->cookie(self::COOKIE));
    }

    /** This browser's device key; a new one is made (and sent as a cookie for 5 years) when it has none. */
    public static function key(Request $request)
    {
        $key = (string) $request->cookie(self::COOKIE);
        if (!self::presented($request)) {
            $key = $request->attributes->get(self::COOKIE) ?: Str::random(40);
            $request->attributes->set(self::COOKIE, $key);   // same key for the rest of this request
            // Same scope as the login session, and shared by www. and the bare domain, so one browser
            // keeps one key (http/https or www/non-www must not look like another device).
            $secure = config('session.secure');
            Cookie::queue(Cookie::make(self::COOKIE, $key, 60 * 24 * 365 * 5, '/', self::cookieDomain($request),
                $secure === null ? $request->isSecure() : (bool) $secure, true, false, 'lax'));
        }
        return $key;
    }

    /** The session's cookie domain if set, else the site's host without "www." (none for localhost / an IP). */
    public static function cookieDomain(Request $request)
    {
        if (config('session.domain')) {
            return config('session.domain');
        }
        $host = strtolower($request->getHost());
        if (strpos($host, '.') === false || filter_var($host, FILTER_VALIDATE_IP)) {
            return null;
        }
        return '.' . preg_replace('/^www\./', '', $host);
    }

    /**
     * May this student use this device? Registers the device as it goes.
     *
     * $claim false (before the login code is checked): only says whether it would be refused, and never
     * takes the free slot, so typing someone's number on another device cannot take their slot.
     *
     * @return string|null null when allowed, else the reason to show the student
     */
    public static function check($studentId, Request $request, $claim = true)
    {
        $key = self::key($request);
        $now = Carbon::now();
        $device = DB::table('student_devices')->where('student_id', $studentId)->where('device_key', $key)->first();

        if (!self::enabled()) {
            if (!$claim) {
                return null;
            }
            self::seen($studentId, $key, $device, $request, $now, $device ? null : self::OTHER);
            return null;
        }
        if ($device && $device->status === self::BLOCKED) {
            DB::table('student_devices')->where('id', $device->id)->update(['last_refused_at' => $now, 'ip' => $request->ip()]);
            return 'This device is blocked for your account. To sign in here, contact us: ' . self::HELP . '.';
        }
        if ($device && $device->status === self::ALLOWED) {
            if ($claim) {
                self::seen($studentId, $key, $device, $request, $now);
            }
            return null;
        }
        if (!$claim && self::allowedCount($studentId) < self::limit()) {
            return null;   // a slot is free: it is taken once the login code is right
        }

        return DB::transaction(function () use ($studentId, $key, $device, $request, $now) {
            // The student row is locked so two devices signing in at once cannot both take the slot
            DB::table('students')->where('id', $studentId)->lockForUpdate()->first();
            // Read again under the lock: another request of this same browser may have just registered it
            $device = DB::table('student_devices')->where('student_id', $studentId)->where('device_key', $key)->first();
            if ($device && $device->status === self::ALLOWED) {
                return null;
            }
            if ($device && $device->status === self::BLOCKED) {
                return 'This device is blocked for your account. To sign in here, contact us: ' . self::HELP . '.';
            }
            if (self::allowedCount($studentId) < self::limit()) {
                self::seen($studentId, $key, $device, $request, $now, self::ALLOWED);
                return null;
            }
            $id = self::seen($studentId, $key, $device, $request, $now, $device ? null : self::OTHER);
            DB::table('student_devices')->where('id', $id)->update(['last_refused_at' => $now]);
            return self::fullMessage();
        });
    }

    /** Insert or refresh the device row; returns its id. $status only for a new row or a change. */
    private static function seen($studentId, $key, $device, Request $request, Carbon $now, $status = null)
    {
        $ua = mb_substr((string) $request->userAgent(), 0, 500);
        if ($device) {
            $set = [];
            if ($status && $status !== $device->status) {
                $set['status'] = $status;
            }
            // last seen at most every 10 minutes: not a write on every page
            if (!$device->last_seen_at || Carbon::parse($device->last_seen_at)->lt($now->copy()->subMinutes(10)) || $set) {
                $set += ['last_seen_at' => $now, 'ip' => $request->ip(), 'user_agent' => $ua, 'label' => self::label($ua), 'updated_at' => $now];
            }
            if ($set) {
                DB::table('student_devices')->where('id', $device->id)->update($set);
            }
            return $device->id;
        }
        return DB::table('student_devices')->insertGetId([
            'student_id' => $studentId, 'device_key' => $key, 'label' => self::label($ua), 'user_agent' => $ua,
            'ip' => $request->ip(), 'status' => $status ?: self::OTHER,
            'first_seen_at' => $now, 'last_seen_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    /** "Chrome on Android" from a user agent. */
    public static function label($ua)
    {
        $os = 'Unknown system';
        foreach (['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS X' => 'Mac', 'CrOS' => 'Chromebook', 'Linux' => 'Linux'] as $needle => $name) {
            if (stripos($ua, $needle) !== false) { $os = $name; break; }
        }
        $browser = 'Browser';
        foreach (['Edg/' => 'Edge', 'OPR/' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'UCBrowser' => 'UC Browser', 'FBAN' => 'Facebook app', 'FBAV' => 'Facebook app',
                     'Firefox/' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari'] as $needle => $name) {
            if (stripos($ua, $needle) !== false) { $browser = $name; break; }
        }
        return $browser . ' on ' . $os;
    }

    // ----- admin actions ------------------------------------------------------------------------

    /** Block a device: it can never sign in. If it was the allowed one, the student is signed out there. */
    public static function block($deviceId)
    {
        return self::change($deviceId, self::BLOCKED);
    }

    /** Unblock: the device is known again but not allowed (it takes the slot if the slot is free when it signs in). */
    public static function unblock($deviceId)
    {
        return self::change($deviceId, self::OTHER);
    }

    /**
     * Allow this device. When all slots are taken, the allowed device used least recently is signed out
     * to make room. Returns the labels of the devices signed out ([] when a slot was free).
     */
    public static function allow($deviceId)
    {
        return DB::transaction(function () use ($deviceId) {
            $d = DB::table('student_devices')->where('id', $deviceId)->lockForUpdate()->first();
            if (!$d) {
                return [];
            }
            $others = DB::table('student_devices')->where('student_id', $d->student_id)->where('status', self::ALLOWED)
                ->where('id', '!=', $d->id)->orderByRaw('last_seen_at is null desc')->orderBy('last_seen_at')->orderBy('id')->get();
            $out = $others->take(max(0, $others->count() - (self::limit() - 1)));
            if ($out->count()) {
                DB::table('student_devices')->whereIn('id', $out->pluck('id')->all())
                    ->update(['status' => self::OTHER, 'changed_by' => Auth::id(), 'updated_at' => Carbon::now()]);
            }
            self::change($deviceId, self::ALLOWED);
            return $out->pluck('label')->all();
        });
    }

    /** Free the slots: the next devices the student signs in from become the allowed ones (e.g. a new phone). */
    public static function release($studentId)
    {
        return DB::table('student_devices')->where('student_id', $studentId)->where('status', self::ALLOWED)
            ->update(['status' => self::OTHER, 'changed_by' => Auth::id(), 'updated_at' => Carbon::now()]);
    }

    private static function change($deviceId, $status)
    {
        $d = DB::table('student_devices')->where('id', $deviceId)->first();
        if ($d) {
            DB::table('student_devices')->where('id', $d->id)->update(['status' => $status, 'changed_by' => Auth::id(), 'updated_at' => Carbon::now()]);
        }
        return $d;
    }
}
