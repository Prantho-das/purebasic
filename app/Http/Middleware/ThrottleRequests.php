<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests as BaseThrottle;

/**
 * Rate limits that don't lock out people who only share an internet connection.
 *
 * Laravel's own limiter counts by IP address alone, and one counter is shared by every limited
 * route. In Bangladesh many phones on the same mobile network, and everyone on a coaching
 * centre's Wi-Fi, reach us from one IP: after a few students typed their login code, the next
 * ones got "Too Many Attempts". Here a limit counts per route, and per account when the route
 * names one ({id}, e.g. the login-code check), so each student has their own attempts.
 * Routes without an account (the contact form) still count per IP, but per route.
 */
class ThrottleRequests extends BaseThrottle
{
    protected function resolveRequestSignature($request)
    {
        if ($user = $request->user()) {
            return sha1('user|' . $user->getAuthIdentifier());
        }
        $route = $request->route();
        $where = $route ? $route->getDomain() . '|' . ($route->getName() ?: $route->uri()) : $request->path();
        $account = $route ? $route->parameter('id') : null;
        if ($account !== null && $account !== '') {
            return sha1($where . '|id|' . $account);
        }
        return sha1($where . '|ip|' . $request->ip());
    }
}
