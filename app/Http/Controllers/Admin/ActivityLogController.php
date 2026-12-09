<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only view of admin_activity_log: sign-ins, every data-changing admin request, and the
 * detailed before/after entries the redesigned screens write. Nothing here edits the log.
 */
class ActivityLogController extends Controller
{
    const TABS = [
        'all' => 'Everything',
        'changes' => 'Changes',
        'signins' => 'Sign-ins',
        'requests' => 'Requests',
    ];

    public function index(Request $request)
    {
        $f = [
            'tab' => array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'all',
            'user' => (string) $request->query('user', ''),
            'q' => trim((string) $request->query('q', '')),
            'type' => (string) $request->query('type', ''),
            'id' => ctype_digit((string) $request->query('id')) ? (string) $request->query('id') : '',
            'from' => $this->date($request->query('from')),
            'to' => $this->date($request->query('to')),
        ];
        $ready = Schema::hasTable('admin_activity_log');
        $admins = DB::table('users')->orderBy('name')->get(['id', 'name', 'email']);

        if (!$ready) {
            $entries = collect();
            return view('admin.activity.index', compact('f', 'entries', 'admins', 'ready') + ['tabs' => self::TABS, 'types' => []]);
        }

        $query = DB::table('admin_activity_log as l')
            ->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->select('l.*', 'u.name as user_name', 'u.email as user_email');

        if ($f['tab'] === 'signins') {
            $query->where('l.action', 'like', 'auth.%');
        } elseif ($f['tab'] === 'requests') {
            $query->where('l.action', 'request');
        } elseif ($f['tab'] === 'changes') {
            $query->where('l.action', '!=', 'request')->where('l.action', 'not like', 'auth.%');
        }
        if ($f['user'] === 'none') {
            $query->whereNull('l.user_id');
        } elseif (ctype_digit($f['user'])) {
            $query->where('l.user_id', (int) $f['user']);
        }
        if ($f['type'] !== '') {
            $query->where('l.subject_type', $f['type']);
        }
        if ($f['id'] !== '') {
            $query->where('l.subject_id', (int) $f['id']);
        }
        if ($f['q'] !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $query->where(function ($w) use ($like) {
                $w->where('l.action', 'like', $like)->orWhere('l.after', 'like', $like)
                    ->orWhere('l.before', 'like', $like)->orWhere('l.ip', 'like', $like);
            });
        }
        if ($f['from']) {
            $query->where('l.created_at', '>=', $f['from'] . ' 00:00:00');
        }
        if ($f['to']) {
            $query->where('l.created_at', '<=', $f['to'] . ' 23:59:59');
        }

        $entries = $query->orderBy('l.id', 'desc')->paginate(50)->appends(array_filter($f, 'strlen'));
        $types = DB::table('admin_activity_log')->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type')->all();
        $tabs = self::TABS;

        return view('admin.activity.index', compact('f', 'entries', 'admins', 'ready', 'tabs', 'types'));
    }

    private function date($v)
    {
        return (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) ? $v : '';
    }
}
