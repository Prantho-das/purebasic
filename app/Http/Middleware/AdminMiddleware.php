<?php

namespace App\Http\Middleware;

use App\Services\Admin\ActivityLog;
use App\Support\AdminAccess;
use Closure;
use Illuminate\Support\Facades\Auth;

/**
 * Lets a request through only for a signed-in, active admin whose role allows the page
 * (App\Support\AdminAccess), and writes every data-changing request to the activity log.
 *
 * Roles live in users.role. A user without a role (column missing or empty) is treated as a
 * super admin: every row in `users` was created by an admin (public registration is off).
 */
class AdminMiddleware
{
    /** Kept for callers from before the role tables; the real list is AdminAccess::roles(). */
    const ROLES = ['super_admin', 'staff'];

    public function handle($request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->guest(route('login'));
        }
        $user = Auth::user();

        if (AdminAccess::isDisabled($user)) {
            ActivityLog::record('auth.refused_disabled', 'users', $user->id);
            Auth::logout();
            $request->session()->invalidate();
            return redirect()->route('login')->withErrors(['email' => 'This admin account is switched off. Ask a super admin.']);
        }

        if (!AdminAccess::roleExists(AdminAccess::roleOf($user))) {
            abort(403);
        }

        $need = AdminAccess::requiredFor($request);
        if (!AdminAccess::can($user, $need)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'You don’t have access to this.'], 403);
            }
            return response()->view('admin.denied', ['need' => $need], 403);
        }

        $response = $next($request);

        if (!AdminAccess::isReadOnly($request)) {
            $module = AdminAccess::moduleFor($request->path());
            ActivityLog::request($request, $response, $module === null ? 'general' : $module);
        }

        return $response;
    }

    public static function roleOf($user)
    {
        return AdminAccess::roleOf($user);
    }
}
