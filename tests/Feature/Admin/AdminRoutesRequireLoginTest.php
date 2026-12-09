<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Every admin route must turn a guest away (redirect to the login page, or 401/403)
 * before any controller code runs. Routes are read from the router, so new admin
 * routes are covered automatically.
 */
class AdminRoutesRequireLoginTest extends TestCase
{
    use DatabaseTransactions;

    /** Admin-only URIs that live outside the /admin prefix. */
    const EXTRA_ADMIN_URIS = ['adminOtp', 'clear-cache', 'updateBulkStudentID'];

    public function test_guests_are_turned_away_from_every_admin_route()
    {
        $failures = [];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (!$this->isAdminUri($uri)) {
                continue;
            }

            $method = collect($route->methods())->reject(function ($m) {
                return $m === 'HEAD';
            })->first();
            $url = '/' . $this->fillParameters($uri, $route->wheres);

            $response = $this->call($method, $url);
            $status = $response->getStatusCode();
            $location = (string) $response->headers->get('Location');

            $turnedAway = in_array($status, [401, 403], true)
                || ($status === 302 && preg_match('#/login$#', $location));

            if (!$turnedAway) {
                $failures[] = sprintf('%-6s %-60s -> %d %s', $method, $url, $status, $location);
            }

        }

        $this->assertEmpty($failures, "Admin routes reachable by a guest:\n" . implode("\n", $failures));
    }

    /** Replace {param} with a value that satisfies the route's where() constraint, if any. */
    private function fillParameters($uri, array $wheres)
    {
        $uri = preg_replace('/\/?\{[^}]+\?\}/', '', $uri);

        return preg_replace_callback('/\{([^}]+)\}/', function ($m) use ($wheres) {
            if (isset($wheres[$m[1]])) {
                foreach (['1', 'up', 'a', '00000000-0000-0000-0000-000000000000'] as $candidate) {
                    if (preg_match('/^(' . $wheres[$m[1]] . ')$/', $candidate)) {
                        return $candidate;
                    }
                }
            }
            return '1';
        }, $uri);
    }

    private function isAdminUri($uri)
    {
        return $uri === 'admin'
            || strpos($uri, 'admin/') === 0
            || in_array($uri, self::EXTRA_ADMIN_URIS, true);
    }
}
