<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use App\Support\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Admin roles and what each may do. Super admins only. The built-in Super admin role is not
 * stored and cannot be changed. A role in use cannot be deleted. Every change is logged with
 * the permissions before and after.
 */
class RoleController extends Controller
{
    public function index()
    {
        $this->requireTables();
        $roles = DB::table('admin_roles as r')
            ->select('r.*',
                DB::raw('(SELECT COUNT(*) FROM admin_role_permissions p WHERE p.role_id = r.id) AS perm_count'),
                DB::raw('(SELECT COUNT(*) FROM users u WHERE u.role = r.slug) AS user_count'))
            ->orderBy('r.name')->get();
        $superCount = DB::table('users')->where(function ($q) {
            $q->where('role', AdminAccess::SUPER)->orWhereNull('role')->orWhere('role', '');
        })->count();
        $total = count(AdminAccess::allPermissions());

        return view('admin.roles.index', compact('roles', 'superCount', 'total'));
    }

    public function create()
    {
        $this->requireTables();
        return view('admin.roles.form', ['role' => null, 'have' => []]);
    }

    public function store(Request $request)
    {
        $this->requireTables();
        $data = $this->validated($request, null);
        $slug = $this->uniqueSlug($data['name']);
        $now = now();

        DB::transaction(function () use ($data, $slug, $now, &$id) {
            $id = DB::table('admin_roles')->insertGetId([
                'slug' => $slug, 'name' => $data['name'], 'description' => $data['description'],
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->savePermissions($id, $data['perms']);
        });

        ActivityLog::record('role.create', 'admin_roles', $id, null, ['name' => $data['name'], 'slug' => $slug, 'permissions' => $data['perms']]);
        AdminAccess::flush();
        return redirect('/admin/roles')->with('success', 'Added the role ' . $data['name'] . '.');
    }

    public function edit($id)
    {
        $this->requireTables();
        $role = DB::table('admin_roles')->where('id', $id)->first();
        abort_unless($role, 404);
        $have = DB::table('admin_role_permissions')->where('role_id', $id)->pluck('permission')->all();
        $userCount = DB::table('users')->where('role', $role->slug)->count();
        return view('admin.roles.form', compact('role', 'have', 'userCount'));
    }

    public function update(Request $request, $id)
    {
        $this->requireTables();
        $role = DB::table('admin_roles')->where('id', $id)->first();
        abort_unless($role, 404);
        $data = $this->validated($request, $role);
        $old = DB::table('admin_role_permissions')->where('role_id', $id)->pluck('permission')->all();

        DB::transaction(function () use ($id, $data) {
            DB::table('admin_roles')->where('id', $id)->update([
                'name' => $data['name'], 'description' => $data['description'], 'updated_at' => now(),
            ]);
            DB::table('admin_role_permissions')->where('role_id', $id)->delete();
            $this->savePermissions($id, $data['perms']);
        });

        $before = [];
        $after = [];
        if ($role->name !== $data['name']) {
            $before['name'] = $role->name;
            $after['name'] = $data['name'];
        }
        if ((string) $role->description !== (string) $data['description']) {
            $before['description'] = $role->description;
            $after['description'] = $data['description'];
        }
        $added = array_values(array_diff($data['perms'], $old));
        $removed = array_values(array_diff($old, $data['perms']));
        if ($added || $removed) {
            $before['permissions removed'] = $removed;
            $after['permissions added'] = $added;
        }
        if ($after || $before) {
            ActivityLog::record('role.update', 'admin_roles', $id, $before, $after);
        }
        AdminAccess::flush();
        return redirect('/admin/roles')->with('success', ($after || $before) ? 'Saved ' . $data['name'] . '.' : 'Nothing changed.');
    }

    public function destroy($id)
    {
        $this->requireTables();
        $role = DB::table('admin_roles')->where('id', $id)->first();
        abort_unless($role, 404);
        $users = DB::table('users')->where('role', $role->slug)->count();
        if ($users > 0) {
            return back()->with('error', $role->name . ' is used by ' . $users . ' ' . Str::plural('account', $users) . '. Give them another role first.');
        }
        $perms = DB::table('admin_role_permissions')->where('role_id', $id)->pluck('permission')->all();
        DB::transaction(function () use ($id) {
            DB::table('admin_role_permissions')->where('role_id', $id)->delete();
            DB::table('admin_roles')->where('id', $id)->delete();
        });
        ActivityLog::record('role.delete', 'admin_roles', $id, ['name' => $role->name, 'slug' => $role->slug, 'description' => $role->description, 'permissions' => $perms]);
        AdminAccess::flush();
        return redirect('/admin/roles')->with('success', 'Deleted the role ' . $role->name . '. Its permissions are kept in the activity log.');
    }

    // ----- helpers ----------------------------------------------------------------------------

    private function validated(Request $request, $role)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('admin_roles', 'name')->ignore($role ? $role->id : null),
                Rule::notIn(['Super admin', 'super admin', 'Super Admin'])],
            'description' => 'nullable|string|max:255',
            'perms' => 'array',
            'perms.*' => ['string', Rule::in(AdminAccess::allPermissions())],
        ], [
            'name.unique' => 'Another role already has this name.',
            'name.not_in' => 'Super admin is the built-in role. Pick another name.',
        ]);
        $perms = array_values(array_unique(isset($data['perms']) ? $data['perms'] : []));
        // manage includes view: store the view too, so the list reads plainly
        foreach ($perms as $p) {
            if (Str::endsWith($p, '.manage')) {
                $perms[] = Str::replaceLast('.manage', '.view', $p);
            }
        }
        $data['perms'] = array_values(array_unique($perms));
        sort($data['perms']);
        $data['description'] = isset($data['description']) ? $data['description'] : null;
        return $data;
    }

    private function savePermissions($roleId, array $perms)
    {
        $rows = [];
        foreach ($perms as $p) {
            $rows[] = ['role_id' => $roleId, 'permission' => $p];
        }
        if ($rows) {
            DB::table('admin_role_permissions')->insert($rows);
        }
    }

    private function uniqueSlug($name)
    {
        $base = Str::slug($name, '_') ?: 'role';
        $base = substr($base, 0, 34);
        $slug = $base;
        $i = 2;
        while ($slug === AdminAccess::SUPER || DB::table('admin_roles')->where('slug', $slug)->exists()) {
            $slug = $base . '_' . $i++;
        }
        return $slug;
    }

    private function requireTables()
    {
        if (!AdminAccess::tablesExist()) {
            abort(response()->view('admin.denied', ['need' => null, 'message' => 'Roles need the latest database migration (2026_12_12_000001). Run it on the server, then reload.'], 409));
        }
    }
}
