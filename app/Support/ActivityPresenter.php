<?php

namespace App\Support;

/** Turns admin_activity_log rows into readable labels, links and before/after rows. */
class ActivityPresenter
{
    const AUTH = [
        'auth.login' => ['Signed in', 'success'],
        'auth.logout' => ['Signed out', 'neutral'],
        'auth.failed' => ['Failed sign-in', 'warning'],
        'auth.lockout' => ['Locked out: too many tries', 'danger'],
        'auth.password_reset' => ['Reset password by e-mail', 'info'],
        'auth.refused_disabled' => ['Refused: account switched off', 'danger'],
    ];

    /** [label, tone] for an entry's action. */
    public static function label($row)
    {
        if (isset(self::AUTH[$row->action])) {
            return self::AUTH[$row->action];
        }
        if ($row->action === 'request') {
            $after = self::decode($row->after);
            $status = isset($after['status']) ? (int) $after['status'] : 0;
            $failed = $status >= 400 || !empty($after['failed']);
            return [isset($after['method']) ? $after['method'] : 'POST', $failed ? 'danger' : 'neutral'];
        }
        $parts = explode('.', $row->action, 2);
        $label = ucfirst(str_replace('_', ' ', $parts[0])) . (isset($parts[1]) ? ' · ' . str_replace('_', ' ', $parts[1]) : '');
        $tone = preg_match('/delete|disable|reject|undo/', $row->action) ? 'warning' : 'info';
        return [$label, $tone];
    }

    /** [text, url|null] for what the entry is about. */
    public static function subject($row)
    {
        if ($row->action === 'request') {
            $after = self::decode($row->after);
            return [isset($after['path']) ? $after['path'] : '', null];
        }
        if (!$row->subject_type || (strpos($row->action, 'auth.') === 0 && (!$row->subject_id || $row->subject_id == $row->user_id))) {
            return ['', null];   // a sign-in is about the person in the Who column
        }
        $id = $row->subject_id;
        $url = null;
        if ($id) {
            if ($row->subject_type === 'students') {
                $url = url('/admin/student_info/' . $id);
            } elseif ($row->subject_type === 'users') {
                $url = url('/admin/view/user/' . $id);
            } elseif ($row->subject_type === 'admin_roles') {
                $url = url('/admin/roles/' . $id . '/edit');
            }
        }
        $name = str_replace('_', ' ', $row->subject_type);
        return [$name . ($id ? ' #' . $id : ''), $url];
    }

    /**
     * Rows for the detail table: [field, old, new]. For a request: its method, URL, outcome and
     * the submitted fields. For a change: every field in before or after.
     */
    public static function details($row)
    {
        $before = self::decode($row->before);
        $after = self::decode($row->after);
        $out = [];
        if ($row->action === 'request') {
            if (!empty($after['route'])) {
                $out[] = ['Route', null, $after['route']];
            }
            if (!empty($after['result'])) {
                $out[] = ['Result', null, $after['result']];
            } elseif (!empty($after['status'])) {
                $out[] = ['Outcome', null, self::status((int) $after['status'])];
            }
            foreach ((array) (isset($after['input']) ? $after['input'] : []) as $k => $v) {
                $out[] = [$k, null, self::text($v)];
            }
            foreach ((array) (isset($after['files']) ? $after['files'] : []) as $k => $v) {
                $out[] = [$k . ' (file)', null, self::text($v)];
            }
            return $out;
        }
        $keys = array_unique(array_merge(array_keys((array) $before), array_keys((array) $after)));
        foreach ($keys as $k) {
            $out[] = [
                $k,
                is_array($before) && array_key_exists($k, $before) ? self::text($before[$k]) : null,
                is_array($after) && array_key_exists($k, $after) ? self::text($after[$k]) : null,
            ];
        }
        if (!$keys && is_string($row->before) && $row->before !== '') {
            $out[] = ['before', $row->before, null];
        }
        return $out;
    }

    public static function decode($json)
    {
        if ($json === null || $json === '') {
            return null;
        }
        $v = json_decode($json, true);
        return json_last_error() === JSON_ERROR_NONE ? $v : $json;
    }

    private static function text($v)
    {
        if ($v === null) {
            return '—';
        }
        if (is_bool($v)) {
            return $v ? 'yes' : 'no';
        }
        if (is_array($v)) {
            return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return (string) $v;
    }

    private static function status($code)
    {
        if ($code >= 500) {
            return $code . ' · server error';
        }
        if ($code === 403) {
            return '403 · refused (no access)';
        }
        if ($code === 422) {
            return '422 · form had errors';
        }
        if ($code >= 400) {
            return $code . ' · refused';
        }
        if ($code >= 300) {
            return $code . ' · done, redirected';
        }
        return $code . ' · done';
    }
}
