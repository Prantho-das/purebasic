<?php

namespace Tests\Feature\Admin;

use App\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminRoleTest extends TestCase
{
    use DatabaseTransactions;

    private function user($role)
    {
        $user = new User(['name' => 'Test admin', 'email' => 'admin@example.test']);
        $user->id = 990001;
        $user->role = $role;
        return $user;
    }

    public function test_existing_admin_without_role_column_still_gets_in()
    {
        $this->actingAs($this->user(null))->get('/admin')->assertStatus(200);
    }

    public function test_staff_and_super_admin_get_in()
    {
        $this->actingAs($this->user('super_admin'))->get('/admin/cms')->assertStatus(200);
        $this->actingAs($this->user('staff'))->get('/admin/cms')->assertStatus(200);
    }

    public function test_unknown_role_is_refused_before_the_controller_runs()
    {
        $this->actingAs($this->user('student'))->get('/admin')->assertStatus(403);
        $this->actingAs($this->user('student'))->post('/admin/addmition/batch/delete/1')->assertStatus(403);
    }

    public function test_admin_login_lands_on_the_admin_panel()
    {
        $this->assertSame('/admin', (new \App\Http\Controllers\Auth\LoginController)->redirectPath());
    }
}
