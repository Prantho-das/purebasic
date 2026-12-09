<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use App\Support\AdminAccess;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Admin panel accounts (table users). Super admins only (AdminNav "perm" => 'super').
 *
 * Accounts are switched off (users.disabled_at), never deleted, so their activity log stays
 * attributable. Nobody can switch off or demote themselves, and the last active super admin
 * cannot be switched off or demoted. Passwords are bcrypt (Laravel's default) and never logged.
 */
class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'off' ? 'off' : 'active';
        $hasDisabled = AdminAccess::tablesExist();

        $users = User::query()
            ->when($hasDisabled, function ($q) use ($tab) {
                $tab === 'off' ? $q->whereNotNull('disabled_at') : $q->whereNull('disabled_at');
            })
            ->orderBy('name')
            ->get();

        $last = $this->lastSeen($users->pluck('id')->all());
        $counts = $hasDisabled ? [
            'active' => User::whereNull('disabled_at')->count(),
            'off' => User::whereNotNull('disabled_at')->count(),
        ] : ['active' => $users->count(), 'off' => 0];

        return view('admin.users.index', compact('users', 'last', 'tab', 'counts', 'hasDisabled'));
    }

    public function create()
    {
        return view('admin.users.form', ['u' => new User(), 'roles' => $this->roleOptions()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $u = new User();
        $u->name = $data['name'];
        $u->email = $data['email'];
        $u->role = $data['role'];
        $u->password = Hash::make($data['password']);
        $u->save();

        ActivityLog::record('admin_user.create', 'users', $u->id, null, ['name' => $u->name, 'email' => $u->email, 'role' => $u->role]);
        return redirect('/admin/all/user')->with('success', 'Added ' . $u->name . ' as ' . AdminAccess::roleName($u->role) . '.');
    }

    public function edit($id)
    {
        $u = User::findOrFail($id);
        return view('admin.users.form', ['u' => $u, 'roles' => $this->roleOptions(), 'last' => $this->lastSeen([$u->id])]);
    }

    public function update(Request $request, $id)
    {
        $u = User::findOrFail($id);
        $data = $this->validated($request, $u);

        if ($data['role'] !== AdminAccess::roleOf($u)) {
            $this->guardDemotion($u);
        }

        $before = ['name' => $u->name, 'email' => $u->email, 'role' => AdminAccess::roleOf($u)];
        $u->name = $data['name'];
        $u->email = $data['email'];
        $u->role = $data['role'];
        $after = ['name' => $u->name, 'email' => $u->email, 'role' => $u->role];
        if (!empty($data['password'])) {
            $u->password = Hash::make($data['password']);
        }
        $u->save();

        $changedBefore = array_diff_assoc($before, $after);
        $changedAfter = array_diff_assoc($after, $before);
        if (!empty($data['password'])) {
            $changedAfter['password'] = 'changed';
        }
        if ($changedAfter) {
            ActivityLog::record('admin_user.update', 'users', $u->id, $changedBefore, $changedAfter);
        }
        return redirect('/admin/all/user')->with('success', $changedAfter ? 'Saved ' . $u->name . '.' : 'Nothing changed.');
    }

    public function disable($id)
    {
        abort_unless(AdminAccess::tablesExist(), 409, 'Run the latest migration first.');
        $u = User::findOrFail($id);
        if ($u->disabled_at) {
            return back()->with('success', $u->name . ' is already switched off.');
        }
        $this->guardDemotion($u);

        $u->disabled_at = now();
        $u->remember_token = null;   // ends "remember me" sessions too
        $u->save();
        ActivityLog::record('admin_user.disable', 'users', $u->id, ['disabled_at' => null], ['disabled_at' => (string) $u->disabled_at]);
        return back()->with('success', $u->name . ' is switched off and signed out. Their history stays.');
    }

    public function enable($id)
    {
        $u = User::findOrFail($id);
        if (!$u->disabled_at) {
            return back();
        }
        $before = (string) $u->disabled_at;
        $u->disabled_at = null;
        $u->save();
        ActivityLog::record('admin_user.enable', 'users', $u->id, ['disabled_at' => $before], ['disabled_at' => null]);
        return back()->with('success', $u->name . ' can sign in again.');
    }

    // ----- your own account (any admin) -------------------------------------------------------

    public function account()
    {
        return view('admin.users.account', ['u' => Auth::user()]);
    }

    public function accountUpdate(Request $request)
    {
        $u = Auth::user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'current_password' => 'required_with:password|nullable|string',
            'password' => 'nullable|string|min:8|confirmed',
        ]);
        if (!empty($data['password']) && !Hash::check($data['current_password'], $u->password)) {
            return back()->withErrors(['current_password' => 'That isn’t your current password.'])->withInput($request->only('name'));
        }

        $after = [];
        $before = [];
        if ($data['name'] !== $u->name) {
            $before['name'] = $u->name;
            $after['name'] = $data['name'];
            $u->name = $data['name'];
        }
        if (!empty($data['password'])) {
            $u->password = Hash::make($data['password']);
            $after['password'] = 'changed';
        }
        if ($after) {
            $u->save();
            ActivityLog::record('admin_user.self_update', 'users', $u->id, $before, $after);
        }
        return redirect('/admin/account')->with('success', $after ? 'Saved.' : 'Nothing changed.');
    }

    // ----- helpers ----------------------------------------------------------------------------

    private function validated(Request $request, $u)
    {
        $roles = array_keys($this->roleOptions());
        return $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($u ? $u->id : null)],
            'role' => ['required', Rule::in($roles)],
            'password' => ($u ? 'nullable' : 'required') . '|string|min:8|confirmed',
        ], [
            'email.unique' => 'Another admin account already uses this e-mail.',
        ]);
    }

    /** Refuse to take super-admin access away from yourself or from the last active super admin. */
    private function guardDemotion(User $u)
    {
        if ((int) $u->id === (int) Auth::id()) {
            abort(back()->withErrors(['role' => 'You can’t switch off or change the role of your own account.'])->withInput());
        }
        if (AdminAccess::isSuper($u) && !$u->disabled_at) {
            $others = User::where('id', '!=', $u->id)
                ->where(function ($q) {
                    $q->where('role', AdminAccess::SUPER)->orWhereNull('role')->orWhere('role', '');
                })
                ->when(AdminAccess::tablesExist(), function ($q) {
                    $q->whereNull('disabled_at');
                })
                ->count();
            if ($others === 0) {
                abort(back()->withErrors(['role' => $u->name . ' is the only active super admin. Make someone else a super admin first.'])->withInput());
            }
        }
    }

    /** slug => label, super admin first. */
    private function roleOptions()
    {
        return [AdminAccess::SUPER => 'Super admin'] + AdminAccess::roles();
    }

    /** user id => ['login' => time|null, 'activity' => time|null] from the activity log. */
    private function lastSeen(array $ids)
    {
        $out = array_fill_keys($ids, ['login' => null, 'activity' => null]);
        if (!$ids || !\Schema::hasTable('admin_activity_log')) {
            return $out;
        }
        $rows = DB::table('admin_activity_log')->whereIn('user_id', $ids)
            ->groupBy('user_id')
            ->select('user_id',
                DB::raw("MAX(CASE WHEN action = 'auth.login' THEN created_at END) AS login"),
                DB::raw('MAX(created_at) AS activity'))
            ->get();
        foreach ($rows as $r) {
            $out[$r->user_id] = ['login' => $r->login, 'activity' => $r->activity];
        }
        return $out;
    }
}
