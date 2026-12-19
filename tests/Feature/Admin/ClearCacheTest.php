<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ClearCacheTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    public function test_super_admin_clears_the_caches_from_the_top_bar()
    {
        $this->actingAs($this->admin());
        $this->get('/admin/cms')->assertOk()->assertSee(route('admin.clear-cache'));
        Cache::put('zz', 'old', 10);

        $this->from('/admin/cms')->post('/admin/clear-cache')->assertRedirect('/admin/cms');
        $this->assertNull(Cache::get('zz'));
        $this->assertSame([], glob(storage_path('framework/views/*.php')));
        $this->get('/admin/cms')->assertOk()->assertSee('All caches cleared.');
        $this->get('/admin/clear-cache')->assertStatus(405);
    }

    public function test_a_failing_cache_is_reported_and_the_rest_still_run()
    {
        $this->actingAs($this->admin());
        $ran = [];
        Artisan::shouldReceive('call')->andReturnUsing(function ($command) use (&$ran) {
            $ran[] = $command;
            if ($command === 'view:clear') {
                throw new \RuntimeException('no permission');
            }
            return 0;
        });
        $toast = $this->post('/admin/clear-cache')->getSession()->get('toast');
        $this->assertSame(['cache:clear', 'view:clear', 'route:clear', 'config:clear'], $ran);
        $this->assertSame('error', $toast[0]);
        $this->assertContains('page templates', $toast[1]);
    }

    public function test_other_roles_cannot_clear_or_see_the_button()
    {
        $staff = $this->admin();
        $staff->role = 'staff';
        $this->actingAs($staff);
        $this->get('/admin/cms')->assertOk()->assertDontSee('Clear cache');
        $this->post('/admin/clear-cache')->assertStatus(403);
    }
}
