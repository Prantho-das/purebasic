<?php

namespace App\Services\Admin;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Records who did what in the admin panel (table admin_activity_log).
 * Until the migration that creates the table has run, entries go to the Laravel log
 * instead, so admin actions never fail because of logging.
 */
class ActivityLog
{
    private static $tableExists;

    public static function record($action, $subjectType, $subjectId, $before = null, $after = null)
    {
        $entry = [
            'user_id' => Auth::id(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'before' => $before === null ? null : json_encode($before),
            'after' => $after === null ? null : json_encode($after),
            'ip' => request() ? request()->ip() : null,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        try {
            if (self::$tableExists === null) {
                self::$tableExists = Schema::hasTable('admin_activity_log');
            }
            if (self::$tableExists) {
                DB::table('admin_activity_log')->insert($entry);
                return;
            }
        } catch (\Throwable $e) {
            // fall through to the file log
        }

        Log::info('admin activity', $entry);
    }

    /** Only the columns worth keeping in a log entry. */
    public static function snapshot($model, array $columns)
    {
        if (!$model) {
            return null;
        }
        $out = [];
        foreach ($columns as $c) {
            $out[$c] = $model->{$c};
        }
        return $out;
    }
}
