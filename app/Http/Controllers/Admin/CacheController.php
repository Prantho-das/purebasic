<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/** The "Clear cache" button in the admin top bar (super admins only, see App\Support\AdminAccess). */
class CacheController extends Controller
{
    const COMMANDS = [
        'cache:clear' => 'saved data', 'view:clear' => 'page templates',
        'route:clear' => 'routes', 'config:clear' => 'settings',
    ];

    /** Clears every cache; one that fails doesn't stop the others. Logins and saved records are not touched. */
    public function clear()
    {
        $failed = [];
        foreach (self::COMMANDS as $command => $label) {
            try {
                Artisan::call($command);
            } catch (\Throwable $e) {
                Log::error('Clear cache: ' . $command . ' failed', ['error' => $e->getMessage()]);
                $failed[] = $label;
            }
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();   // PHP's own copy of the code, where the server uses it
        }

        // Shown as a toast by the layout: not every admin page prints the success/error message.
        return back()->with('toast', $failed
            ? ['error', 'Some caches could not be cleared: ' . implode(', ', $failed) . '. The details are in the log.']
            : ['success', 'All caches cleared.']);
    }
}
