<?php

namespace Tests\Feature\Admin;

use App\Support\AdminAccess;
use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RolesAndActivityTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function role(array $perms)
    {
        $slug = 'zz_' . uniqid();
        $id = DB::table('admin_roles')->insertGetId(['slug' => $slug, 'name' => 'Zz ' . $slug]);
        foreach ($perms as $p) {
            DB::table('admin_role_permissions')->insert(['role_id' => $id, 'permission' => $p]);
        }
        AdminAccess::flush();   // the access cache lives for one request in production; a test makes several
        return $slug;
    }

    private function staff(array $perms)
    {
        $u = new User(['name' => 'Zz staff', 'email' => 'zz-staff@example.test']);
        $u->id = 990002;
        $u->role = $this->role($perms);
        return $u;
    }

    private function savedUser($role = 'super_admin', array $over = [])
    {
        $id = DB::table('users')->insertGetId($over + [
            'name' => 'Zz admin ' . uniqid(), 'email' => 'zz' . uniqid() . '@example.test',
            'role' => $role, 'password' => Hash::make('right-password-1'),
        ]);
        return User::find($id);
    }

    private function lastLog($action)
    {
        return DB::table('admin_activity_log')->where('action', $action)->orderBy('id', 'desc')->first();
    }

    public function test_every_admin_route_belongs_to_a_module_or_is_deliberately_open_or_super_only()
    {
        $open = $super = [];
        foreach (app('router')->getRoutes() as $r) {
            if (!in_array('admin', $r->gatherMiddleware(), true)) {
                continue;
            }
            $m = AdminAccess::moduleFor(preg_replace('/\{[^}]+\}/', '1', $r->uri()));
            if ($m === null) {
                $open[] = $r->uri();
            } elseif ($m === 'super') {
                $super[] = $r->uri();
            }
        }
        sort($open);
        $this->assertSame(['admin', 'admin/account', 'admin/account', 'adminOtp'], $open);
        foreach ($super as $uri) {
            $this->assertRegExp('#^((admin/)?clear-cache|updateBulkStudentID|admin/(all|view|delete|create|store)/user|admin/users/|admin/roles)#', $uri, "$uri is super-admin only by accident");
        }
    }

    public function test_a_role_sees_and_opens_only_its_modules()
    {
        $this->actingAs($this->staff(['notices.view']));

        $page = $this->get('/admin/all/notice')->assertOk();
        $page->assertSee('href="' . url('/admin/all/notice') . '"');
        $page->assertDontSee('href="' . url('/admin/all/subject') . '"');
        $page->assertDontSee('href="' . url('/admin/all/user') . '"');
        $page->assertDontSee('class="ad-search"');                     // student search needs Students

        $this->get('/admin/all/subject')->assertStatus(403)->assertSee('No access');
        $this->post('/admin/delete/notice/1')->assertStatus(403);       // view only
        $this->get('/admin')->assertOk();                               // dashboard: any admin
        $this->get('/admin/account')->assertOk();
    }

    public function test_manage_includes_view_and_read_only_posts_need_only_view()
    {
        $this->actingAs($this->staff(['subjects.manage']));
        $this->get('/admin/all/subject')->assertOk();

        $this->actingAs($this->staff(['students.view']));
        $this->assertNotEquals(403, $this->post('/admin/findUserByName', ['name' => 'Zz'])->status());
        $this->post('/admin/student-delete/1')->assertStatus(403);
    }

    public function test_admin_users_and_roles_are_super_admin_only()
    {
        $this->actingAs($this->staff(AdminAccess::allPermissions()));
        $this->get('/admin/all/user')->assertStatus(403);
        $this->get('/admin/roles')->assertStatus(403);
        $this->post('/admin/roles', ['name' => 'Zz sneaky'])->assertStatus(403);
        $this->get('/admin/activity')->assertOk();   // activity.view is in allPermissions
    }

    public function test_bulk_settlement_needs_its_own_ability()
    {
        $this->actingAs($this->staff(['dues.manage']));
        $this->get('/admin/dues')->assertOk();
        $this->get('/admin/dues/bulk')->assertStatus(403);

        $this->actingAs($this->staff(['dues.manage', 'dues.bulk']));
        $this->get('/admin/dues/bulk')->assertOk();
    }

    public function test_a_switched_off_account_is_signed_out_and_cannot_sign_in()
    {
        $u = $this->savedUser('super_admin', ['disabled_at' => now()]);
        $this->actingAs($u)->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame((int) $u->id, (int) $this->lastLog('auth.refused_disabled')->subject_id);

        $this->post('/login', ['email' => $u->email, 'password' => 'right-password-1']);
        $this->assertGuest();
        $this->assertNotNull($this->lastLog('auth.failed'));
    }

    public function test_sign_in_sign_out_and_failed_sign_in_are_logged_without_passwords()
    {
        $u = $this->savedUser();

        $this->post('/login', ['email' => $u->email, 'password' => 'wrong-password'])->assertRedirect();
        $failed = $this->lastLog('auth.failed');
        $this->assertNull($failed->user_id);
        $this->assertContains($u->email, $failed->after);
        $this->assertNotContains('wrong-password', $failed->after);

        $this->post('/login', ['email' => $u->email, 'password' => 'right-password-1'])->assertRedirect('/admin');
        $this->assertSame((int) $u->id, (int) $this->lastLog('auth.login')->user_id);

        $this->post('/logout');
        $this->assertSame((int) $u->id, (int) $this->lastLog('auth.logout')->user_id);
    }

    public function test_every_changing_request_is_logged_with_secrets_masked()
    {
        $this->actingAs($this->admin());
        $email = 'zz-new-' . uniqid() . '@example.test';
        $this->post('/admin/store/user', [
            'name' => 'Zz New', 'email' => $email, 'role' => 'super_admin',
            'password' => 'secret-pass-9', 'password_confirmation' => 'secret-pass-9',
        ])->assertRedirect('/admin/all/user');

        $req = $this->lastLog('request');
        $this->assertNotContains('secret-pass-9', $req->after);
        $after = json_decode($req->after, true);
        $this->assertSame('/admin/store/user', $after['path']);
        $this->assertSame('[hidden]', $after['input']['password']);
        $this->assertSame($email, $after['input']['email']);
        $this->assertContains('Added Zz New', $after['result']);

        $create = $this->lastLog('admin_user.create');
        $this->assertNotContains('secret-pass-9', $create->after);
        $this->assertTrue(Hash::check('secret-pass-9', User::where('email', $email)->value('password')));

        // read-only pages and searches are not logged
        $n = DB::table('admin_activity_log')->where('action', 'request')->count();
        $this->get('/admin/all/user');
        $this->post('/admin/findUserByName', ['name' => 'Zz']);
        $this->assertSame($n, DB::table('admin_activity_log')->where('action', 'request')->count());
    }

    public function test_cannot_switch_off_yourself_or_the_last_super_admin()
    {
        $me = $this->savedUser();
        $this->actingAs($me)->post(route('admin.users.disable', $me->id))->assertSessionHasErrors('role');
        $this->assertNull($me->fresh()->disabled_at);

        // the signed-in fixture admin is not a stored row, so $only is the only active super admin
        DB::table('users')->where('id', '!=', $me->id)->where(function ($q) {
            $q->where('role', 'super_admin')->orWhereNull('role');
        })->update(['role' => 'staff']);
        $only = $me;
        $this->actingAs($this->admin())->post(route('admin.users.disable', $only->id))->assertSessionHasErrors('role');
        $this->post(route('admin.users.update', $only->id), ['name' => $only->name, 'email' => $only->email, 'role' => 'staff'])
            ->assertSessionHasErrors('role');
        $this->assertSame('super_admin', $only->fresh()->role);

        $other = $this->savedUser('staff');
        $this->post(route('admin.users.disable', $other->id))->assertSessionHas('success');
        $this->assertNotNull($other->fresh()->disabled_at);
        $this->post(route('admin.users.enable', $other->id))->assertSessionHas('success');
        $this->assertNull($other->fresh()->disabled_at);
        $this->assertNotNull($this->lastLog('admin_user.disable'));
    }

    public function test_roles_can_be_created_changed_and_deleted_only_when_unused()
    {
        $this->actingAs($this->admin());
        $this->post('/admin/roles', ['name' => 'Zz Accounts', 'perms' => ['payments.manage', 'not.a.permission']])
            ->assertSessionHasErrors('perms.1');
        $this->post('/admin/roles', ['name' => 'Zz Accounts', 'perms' => ['payments.manage', 'dues.view']])->assertRedirect('/admin/roles');
        $role = DB::table('admin_roles')->where('name', 'Zz Accounts')->first();
        $perms = DB::table('admin_role_permissions')->where('role_id', $role->id)->orderBy('permission')->pluck('permission')->all();
        $this->assertSame(['dues.view', 'payments.manage', 'payments.view'], $perms);

        $this->post('/admin/roles/' . $role->id, ['name' => 'Zz Accounts', 'perms' => ['payments.view']])->assertRedirect('/admin/roles');
        $log = $this->lastLog('role.update');
        $this->assertContains('payments.manage', $log->before);

        $user = $this->savedUser($role->slug);
        $this->post('/admin/roles/' . $role->id . '/delete')->assertSessionHas('error');
        DB::table('users')->where('id', $user->id)->update(['role' => 'staff']);
        $this->post('/admin/roles/' . $role->id . '/delete')->assertSessionHas('success');
        $this->assertNull(DB::table('admin_roles')->where('id', $role->id)->first());
        $this->assertContains('payments.view', $this->lastLog('role.delete')->before);
    }

    public function test_activity_page_filters_by_kind_and_person()
    {
        $this->actingAs($this->admin());
        $a = $this->savedUser();
        DB::table('admin_activity_log')->insert([
            ['user_id' => $a->id, 'action' => 'auth.login', 'subject_type' => 'users', 'subject_id' => $a->id, 'created_at' => now(), 'after' => null],
            ['user_id' => $a->id, 'action' => 'notice.delete', 'subject_type' => 'notices', 'subject_id' => 7, 'created_at' => now(), 'after' => null],
            ['user_id' => $a->id, 'action' => 'request', 'subject_type' => 'notices', 'subject_id' => 7, 'created_at' => now(),
                'after' => json_encode(['method' => 'POST', 'path' => '/admin/delete/notice/7', 'status' => 302, 'input' => []])],
        ]);
        $actions = function ($url) {
            return $this->get($url)->assertOk()->viewData('entries')->pluck('action')->sort()->values()->all();
        };
        $this->assertSame(['auth.login', 'notice.delete', 'request'], $actions('/admin/activity?user=' . $a->id));
        $this->assertSame(['auth.login'], $actions('/admin/activity?tab=signins&user=' . $a->id));
        $this->assertSame(['notice.delete'], $actions('/admin/activity?tab=changes&user=' . $a->id));
        $this->assertSame(['notice.delete', 'request'], $actions('/admin/activity?type=notices&id=7&user=' . $a->id));
        $this->get('/admin/activity?user=' . $a->id)->assertSee('/admin/delete/notice/7')->assertSee('Signed in');
    }

    public function test_your_own_account_password_needs_the_current_one()
    {
        $me = $this->savedUser('staff');
        $this->actingAs($me);
        $this->post('/admin/account', ['name' => 'Zz Me', 'current_password' => 'nope', 'password' => 'new-pass-123', 'password_confirmation' => 'new-pass-123'])
            ->assertSessionHasErrors('current_password');
        $this->post('/admin/account', ['name' => 'Zz Me', 'current_password' => 'right-password-1', 'password' => 'new-pass-123', 'password_confirmation' => 'new-pass-123'])
            ->assertSessionHas('success');
        $this->assertTrue(Hash::check('new-pass-123', $me->fresh()->password));
        $this->assertSame('Zz Me', $me->fresh()->name);
    }
}
