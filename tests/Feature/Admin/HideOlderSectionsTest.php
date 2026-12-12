<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Homepage sections: one click hides the older-design sections once the new design shows. */
class HideOlderSectionsTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function section($type, $title, $active = 1)
    {
        return DB::table('home_sections')->insertGetId(['title' => $title, 'section_type' => $type, 'is_active' => $active,
            'order_num' => 1, 'dynamic_data' => json_encode(['settings' => [], 'items' => []]), 'created_at' => now(), 'updated_at' => now()]);
    }

    protected function setUp()
    {
        parent::setUp();
        DB::table('home_sections')->delete();
        $this->actingAs($this->admin());
    }

    public function test_notice_lists_older_visible_sections()
    {
        $this->section('hero_intro', 'New hero');
        $this->section('testimonial', 'Old testimonials');
        $this->section('books', 'Old books', 0);

        $this->get('/admin/sections')->assertOk()
            ->assertSee('Hide older sections')
            ->assertSee('Old testimonials')
            ->assertViewHas('older', function ($older) { return $older->count() === 1; });
    }

    public function test_hides_only_older_visible_sections_and_logs_it()
    {
        $hero = $this->section('hero_intro', 'New hero');
        $mentor = $this->section('mentor', 'Mentors');
        $old1 = $this->section('testimonial', 'Old testimonials');
        $old2 = $this->section('hero_slider', 'Old slider');
        $before = DB::table('home_sections')->count();

        $this->from('/admin/sections')->post('/admin/sections/hide-older')
            ->assertRedirect('/admin/sections')->assertSessionHas('success');

        $active = DB::table('home_sections')->pluck('is_active', 'id');
        $this->assertEquals(1, $active[$hero]);
        $this->assertEquals(1, $active[$mentor]);
        $this->assertEquals(0, $active[$old1]);
        $this->assertEquals(0, $active[$old2]);
        $this->assertSame($before, DB::table('home_sections')->count(), 'nothing deleted');
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'home_sections.hide_older')->exists());

        $this->get('/admin/sections')->assertDontSee('Hide older sections');
    }

    public function test_does_nothing_when_no_new_design_section_is_visible()
    {
        $old = $this->section('testimonial', 'Old testimonials');
        $this->section('hero_intro', 'New hero', 0);

        $this->from('/admin/sections')->post('/admin/sections/hide-older')->assertSessionHas('error');
        $this->assertEquals(1, DB::table('home_sections')->where('id', $old)->value('is_active'));
        $this->get('/admin/sections')->assertDontSee('Hide older sections');
    }

    public function test_guest_cannot_hide_sections()
    {
        $old = $this->section('testimonial', 'Old testimonials');
        $this->section('hero_intro', 'New hero');
        auth()->logout();

        $this->post('/admin/sections/hide-older');
        $this->assertEquals(1, DB::table('home_sections')->where('id', $old)->value('is_active'));
    }
}
