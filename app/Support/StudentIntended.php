<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The page a logged-out student asked for (an Enroll button, a lecture…), so login can bring them back
 * to it instead of the home page. Its own session key: Laravel's url.intended belongs to the admin login.
 * Only paths on this site are kept, so a crafted link cannot send a student elsewhere after login.
 */
class StudentIntended
{
    const KEY = 'student_intended';

    /** Remember this request's page, if it is one worth returning to (a normal page view). */
    public static function remember(Request $request)
    {
        if ($request->isMethod('GET') && !$request->ajax() && !$request->expectsJson()) {
            self::put($request->getRequestUri());
        }
    }

    public static function put($path)
    {
        $path = self::localPath($path);
        if ($path !== null) {
            session()->put(self::KEY, $path);
        }
    }

    /** Where to go after login: the remembered page (forgotten once used), else $default. */
    public static function pull($default = '/home')
    {
        $path = self::localPath(session()->pull(self::KEY));
        return $path !== null ? url($path) : url($default);
    }

    /** A path on this site ("/student/batch/103/enroll?x=1"), without the site's subfolder; null otherwise. */
    private static function localPath($path)
    {
        $path = trim((string) $path);
        if ($path === '' || $path[0] !== '/' || strpos($path, '//') === 0 || strpos($path, '\\') !== false) {
            return null;   // empty, absolute or protocol-relative ("//evil.example")
        }
        $base = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
        if ($base !== '' && strpos($path, $base . '/') === 0) {
            $path = substr($path, strlen($base));
        }
        if (preg_match('#^/student/(login|logout|otp|password|register)#', $path)) {
            return null;   // returning to a login step would loop
        }
        return $path;
    }
}
