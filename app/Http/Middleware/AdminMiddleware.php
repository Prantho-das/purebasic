<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * Lets a request through only for a signed-in admin panel user.
 *
 * Roles live in users.role (migration 2026_12_10_000001). Until that migration has run
 * the column is missing, so a user without a role is treated as a super admin: every row
 * in `users` was created by an admin (public registration is off), so this keeps the
 * current two accounts working and changes nothing for them.
 */
class AdminMiddleware
{
    const ROLES = ['super_admin', 'staff'];

    public function handle($request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'));
        }

        if (!in_array(self::roleOf(Auth::user()), self::ROLES, true)) {
            abort(403);
        }

        return $next($request);
    }

    public static function roleOf($user)
    {
        return $user->role ?: 'super_admin';
    }
}
