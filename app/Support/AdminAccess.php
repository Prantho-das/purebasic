<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Who may open which admin page.
 *
 * - users.role holds a role slug. 'super_admin' is built in and may do everything; every other
 *   role is a row in admin_roles with its permissions in admin_role_permissions.
 * - A permission is "<module>.view" (open its pages) or "<module>.manage" (change data there);
 *   manage includes view. Modules are the sidebar items (AdminNav "perm"), so a page belongs to
 *   the module whose sidebar item it highlights. A few extra abilities sit on top (ABILITIES).
 * - GET pages need view; anything else needs manage, except the read-only POSTs listed below
 *   (search boxes and table loaders).
 * - An admin URL that belongs to no module is super admin only, so a new page is closed until
 *   someone gives it a module.
 *
 * Until migration 2026_12_12_000001 has run there are no role tables: then super_admin and the
 * old 'staff' role keep the full access they had before.
 */
class AdminAccess
{
    const SUPER = 'super_admin';

    /** Abilities beyond view/manage. */
    const ABILITIES = [
        'dues.bulk' => 'Settle old dues in bulk, and undo a bulk run',
    ];

    /** Modules with nothing to change: only "view" is offered. */
    const VIEW_ONLY = ['activity'];

    /** Admin URLs the sidebar patterns don't cover, by module (null = any admin). Checked after the sidebar. */
    const EXTRA_ROUTES = [
        'admin/add/anytime-exam/*' => 'exams',
        'admin/view/*' => 'exams',          // AdminController@view: an exam's questions
        'admin/solve/*' => 'exams',
        'admin/*/job' => 'notices',
        'admin/upload/job' => 'notices',
        'admin/*/news' => 'notices',
        'admin/*/news/*' => 'notices',
        'admin/upload/news' => 'notices',
        'admin/enable/otpRequired/*' => 'students',
        'admin/disable/otpRequired/*' => 'students',
        'admin/findUserBy*' => 'students',
        'admin/student-delete/*' => 'students',
        'admin/student/approve/*' => 'students',
        'admin/student/pending/*' => 'students',
        'admin/enroll/*' => 'enrolments',
        'admin/payment/*' => 'payments',
        'admin/home-page-edit' => 'website',
        'adminOtp' => null,                 // the test student's login code, shown on the dashboard
        'admin/account' => null,            // your own name and password
    ];

    /** POST routes that only read (searches, table loaders): they need view, not manage. */
    const READ_ONLY_POSTS = [
        'admin/findUserById', 'admin/findUserByMobile', 'admin/findUserByName',
        'admin/lecture-sheet',
        'admin/batch_student/enroll',
        'admin/payment_history/loadData',
        'admin/payment/report',
        'admin/report/summary/data',
        'admin/bulk-sms/preview',           // counts who would get the SMS, sends nothing
    ];

    private static $memo = [];

    // ----- modules ---------------------------------------------------------------------------

    /**
     * Modules a role can be given, grouped like the sidebar:
     * [ ['label' => 'Students', 'modules' => [key => title, ...]], ... ]
     */
    public static function moduleGroups()
    {
        $out = [];
        foreach (AdminNav::groups() as $group) {
            $mods = [];
            foreach ($group['items'] as $item) {
                if (!empty($item['perm']) && $item['perm'] !== 'super') {
                    $mods[$item['perm']] = $mods[$item['perm']] ?? $item['title'];   // pages sharing a permission keep the first page's name
                }
            }
            if ($mods) {
                $out[] = ['label' => $group['label'] ?: 'General', 'modules' => $mods];
            }
        }
        return $out;
    }

    /** Every permission string a role may hold. */
    public static function allPermissions()
    {
        $all = [];
        foreach (self::moduleGroups() as $g) {
            foreach (array_keys($g['modules']) as $m) {
                $all[] = $m . '.view';
                if (!in_array($m, self::VIEW_ONLY, true)) {
                    $all[] = $m . '.manage';
                }
            }
        }
        return array_merge($all, array_keys(self::ABILITIES));
    }

    // ----- what a request needs ---------------------------------------------------------------

    /** The module a path belongs to: a key, null (any admin) or 'super'. */
    public static function moduleFor($path)
    {
        $path = trim($path, '/');
        // sidebar patterns first (they are the specific ones), then the extras
        foreach (AdminNav::groups() as $group) {
            foreach ($group['items'] as $item) {
                foreach ($item['match'] as $pattern) {
                    if (Str::is($pattern, $path)) {
                        return array_key_exists('perm', $item) ? $item['perm'] : 'super';
                    }
                }
            }
        }
        foreach (self::EXTRA_ROUTES as $pattern => $module) {
            if (Str::is($pattern, $path)) {
                return $module;
            }
        }
        return 'super';
    }

    /** The permission a request needs: a string, null (any admin) or 'super'. */
    public static function requiredFor(Request $request)
    {
        $module = self::moduleFor($request->path());
        if ($module === null || $module === 'super') {
            return $module;
        }
        return $module . (self::isReadOnly($request) ? '.view' : '.manage');
    }

    /** GET/HEAD, or a POST that only reads. */
    public static function isReadOnly(Request $request)
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return true;
        }
        return $request->method() === 'POST' && in_array(trim($request->path(), '/'), self::READ_ONLY_POSTS, true);
    }

    // ----- what a user has --------------------------------------------------------------------

    public static function roleOf($user)
    {
        return ($user && $user->role) ? $user->role : self::SUPER;
    }

    public static function isSuper($user)
    {
        return self::roleOf($user) === self::SUPER;
    }

    public static function isDisabled($user)
    {
        return $user && !empty($user->disabled_at);
    }

    /** True if $perm (string, null = any admin, 'super') is allowed for $user. */
    public static function can($user, $perm)
    {
        if (!$user || self::isDisabled($user) || !self::roleExists(self::roleOf($user))) {
            return false;
        }
        if (self::isSuper($user)) {
            return true;
        }
        if ($perm === null) {
            return true;
        }
        if ($perm === 'super') {
            return false;
        }
        $have = self::permissionsOf(self::roleOf($user));
        if (in_array($perm, $have, true)) {
            return true;
        }
        // manage includes view
        return Str::endsWith($perm, '.view') && in_array(Str::replaceLast('.view', '.manage', $perm), $have, true);
    }

    /** Sidebar check: may the user open this nav item's list page? */
    public static function canSeeItem($user, array $item)
    {
        $perm = array_key_exists('perm', $item) ? $item['perm'] : 'super';
        return self::can($user, ($perm === null || $perm === 'super') ? $perm : $perm . '.view');
    }

    // ----- roles ------------------------------------------------------------------------------

    public static function tablesExist()
    {
        return self::memo('tables', function () {
            try {
                return Schema::hasTable('admin_roles') && Schema::hasTable('admin_role_permissions');
            } catch (\Throwable $e) {
                return false;
            }
        });
    }

    public static function roleExists($slug)
    {
        if ($slug === self::SUPER) {
            return true;
        }
        if (!self::tablesExist()) {
            return $slug === 'staff';
        }
        return array_key_exists($slug, self::roles());
    }

    /** slug => name, for roles stored in admin_roles. */
    public static function roles()
    {
        return self::memo('roles', function () {
            if (!self::tablesExist()) {
                return ['staff' => 'Staff'];
            }
            return DB::table('admin_roles')->orderBy('name')->pluck('name', 'slug')->all();
        });
    }

    /** The permissions a stored role holds. */
    public static function permissionsOf($slug)
    {
        return self::memo('perms:' . $slug, function () use ($slug) {
            if (!self::tablesExist()) {
                // before the migration: staff kept full access, as it had
                return $slug === 'staff' ? array_values(array_diff(self::allPermissions(), array_keys(self::ABILITIES), ['activity.view'])) : [];
            }
            return DB::table('admin_role_permissions as p')
                ->join('admin_roles as r', 'r.id', '=', 'p.role_id')
                ->where('r.slug', $slug)
                ->pluck('p.permission')->all();
        });
    }

    /** Label for a role slug. */
    public static function roleName($slug)
    {
        if ($slug === self::SUPER || $slug === null || $slug === '') {
            return 'Super admin';
        }
        $roles = self::roles();
        return isset($roles[$slug]) ? $roles[$slug] : $slug . ' (missing role)';
    }

    /** Forget what this request has looked up (after a role is saved). */
    public static function flush()
    {
        self::$memo = [];
    }

    private static function memo($key, \Closure $fn)
    {
        // keyed by the application instance, so each test (new app) starts fresh
        $scope = spl_object_hash(app());
        if (!isset(self::$memo[$scope]) || !array_key_exists($key, self::$memo[$scope])) {
            if (!isset(self::$memo[$scope])) {
                self::$memo = [$scope => []];
            }
            self::$memo[$scope][$key] = $fn();
        }
        return self::$memo[$scope][$key];
    }
}
