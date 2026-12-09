<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** /login: the admin sign-in page. */
class AdminLoginPageTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    public function test_page_renders_and_wrong_password_is_reported()
    {
        $this->get('/login')->assertOk()->assertSee('Sign in')->assertSee('Purebasic')
            ->assertSee(route('student.login'))->assertSee('autocomplete="current-password"', false);

        $this->from('/login')->post('/login', ['email' => 'zz-nobody@example.com', 'password' => 'wrong'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->get('/login')->assertSee('These credentials do not match our records.');
    }

    public function test_admin_signs_in_and_is_sent_to_the_dashboard()
    {
        $admin = $this->admin();
        $admin->forceFill(['password' => bcrypt('Zz-secret-1')])->save();
        $this->post('/login', ['email' => $admin->email, 'password' => 'Zz-secret-1'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
        $this->get('/login')->assertRedirect();   // already signed in
    }
}
