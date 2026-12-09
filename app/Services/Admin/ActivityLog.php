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

    /** Field names whose values are never written to the log. */
    const SECRET_FIELDS = '/pass|token|secret|otp|(^|_)pin($|_)|card_?(no|number)|cvv|api_?key/i';

    public static function record($action, $subjectType, $subjectId, $before = null, $after = null, $userId = null)
    {
        $entry = [
            'user_id' => $userId !== null ? $userId : Auth::id(),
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

    /**
     * One entry for an admin request that changes data (any method but GET/HEAD): who, which
     * URL, the outcome and the submitted fields, with secrets masked and long values cut.
     */
    public static function request($request, $response, $module = null)
    {
        $route = $request->route();
        $status = $response ? $response->getStatusCode() : null;
        $after = [
            'method' => $request->method(),
            'path' => '/' . ltrim($request->path(), '/'),
            'route' => $route ? ($route->getName() ?: $route->getActionName()) : null,
            'module' => $module,
            'status' => $status,
            'input' => self::clean($request->except(['_token', '_method'])),
        ];
        // What the admin was told: the flash message of a redirect, or the form errors.
        if ($response && $response->isRedirection() && $request->hasSession()) {
            $s = $request->session();
            $errors = $s->get('errors');
            if ($errors && method_exists($errors, 'any') && $errors->any()) {
                $after['result'] = 'Form had errors: ' . mb_substr(implode(' ', $errors->all()), 0, 300);
                $after['failed'] = true;
            } elseif ($s->has('error')) {
                $after['result'] = self::message($s->get('error'), 'Refused');
                $after['failed'] = true;
            } elseif ($s->has('success')) {
                $after['result'] = self::message($s->get('success'), 'Done');
            }
        }
        $files = [];
        foreach ($request->allFiles() as $key => $file) {
            $files[$key] = is_array($file) ? count($file) . ' files' : ($file ? $file->getClientOriginalName() : null);
        }
        if ($files) {
            $after['files'] = $files;
        }
        $json = json_encode($after);
        if (strlen($json) > 16000) {
            $after['input'] = '[too long to keep: ' . strlen($json) . ' bytes]';
        }

        $subjectId = null;
        if ($route) {
            foreach ($route->parameters() as $v) {
                if (is_scalar($v) && ctype_digit((string) $v)) {
                    $subjectId = (int) $v;
                    break;
                }
            }
        }
        self::record('request', $module, $subjectId, null, $after);
    }

    /** A flash message as text; legacy screens flash the placeholder 'value'. */
    private static function message($m, $fallback)
    {
        return (is_string($m) && mb_strlen($m) > 5 && $m !== 'value') ? mb_substr($m, 0, 300) : $fallback;
    }

    /** Mask secret fields, shorten long text, cap long lists. */
    public static function clean($value, $key = '')
    {
        if ($key !== '' && !is_int($key) && preg_match(self::SECRET_FIELDS, $key)) {
            return ($value === null || $value === '') ? $value : '[hidden]';
        }
        if (is_array($value)) {
            $out = [];
            $i = 0;
            foreach ($value as $k => $v) {
                if (++$i > 50) {
                    $out['…'] = (count($value) - 50) . ' more';
                    break;
                }
                $out[$k] = self::clean($v, $k);
            }
            return $out;
        }
        if (is_string($value)) {
            $value = strip_tags($value);
            return mb_strlen($value) > 300 ? mb_substr($value, 0, 300) . '…' : $value;
        }
        return is_scalar($value) || $value === null ? $value : '[' . gettype($value) . ']';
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
