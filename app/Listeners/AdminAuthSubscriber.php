<?php

namespace App\Listeners;

use App\Services\Admin\ActivityLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;

/**
 * Admin sign-in trail in the activity log. Only the "web" guard signs in admin users (students
 * have their own session login), so these events are admin-only. Passwords are never logged.
 */
class AdminAuthSubscriber
{
    public function onLogin(Login $e)
    {
        if ($e->guard !== 'web') {
            return;
        }
        ActivityLog::record('auth.login', 'users', $e->user->getAuthIdentifier(), null, [
            'remember' => (bool) $e->remember,
            'agent' => self::agent(),
        ], $e->user->getAuthIdentifier());
    }

    public function onLogout(Logout $e)
    {
        if ($e->guard !== 'web' || !$e->user) {
            return;
        }
        ActivityLog::record('auth.logout', 'users', $e->user->getAuthIdentifier(), null, null, $e->user->getAuthIdentifier());
    }

    public function onFailed(Failed $e)
    {
        if ($e->guard !== 'web') {
            return;
        }
        $id = $e->user ? $e->user->getAuthIdentifier() : null;
        ActivityLog::record('auth.failed', 'users', $id, null, [
            'email' => isset($e->credentials['email']) ? mb_substr((string) $e->credentials['email'], 0, 120) : null,
            'reason' => $e->user ? 'wrong password or account switched off' : 'no active account with this e-mail',
            'agent' => self::agent(),
        ]);
    }

    public function onLockout(Lockout $e)
    {
        ActivityLog::record('auth.lockout', 'users', null, null, [
            'email' => mb_substr((string) $e->request->input('email'), 0, 120),
            'agent' => self::agent(),
        ]);
    }

    public function onPasswordReset(PasswordReset $e)
    {
        ActivityLog::record('auth.password_reset', 'users', $e->user->getAuthIdentifier(), null, null, $e->user->getAuthIdentifier());
    }

    public function subscribe($events)
    {
        $events->listen(Login::class, self::class . '@onLogin');
        $events->listen(Logout::class, self::class . '@onLogout');
        $events->listen(Failed::class, self::class . '@onFailed');
        $events->listen(Lockout::class, self::class . '@onLockout');
        $events->listen(PasswordReset::class, self::class . '@onPasswordReset');
    }

    private static function agent()
    {
        return mb_substr((string) request()->userAgent(), 0, 200);
    }
}
