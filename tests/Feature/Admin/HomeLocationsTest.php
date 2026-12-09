<?php

namespace Tests\Feature\Admin;

use App\HomeSection;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Locations feeds the homepage "locations" section (Active + Show on homepage), then the section's own entries. */
class HomeLocationsTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function section(array $items, $active = 1)
    {
        DB::table('home_sections')->where('section_type', 'locations')->update(['is_active' => 0]);
        $id = DB::table('home_sections')->insertGetId(['title' => 'Zz Our locations', 'section_type' => 'locations', 'is_active' => $active,
            'order_num' => -1, 'dynamic_data' => json_encode($items), 'created_at' => now(), 'updated_at' => now()]);
        return HomeSection::find($id);
    }

    private function location($name, $status, $home, $link = 'https://maps.app.goo.gl/zz')
    {
        DB::table('locations')->insert(['name' => $name, 'map_link' => $link, 'status' => $status, 'is_homepage' => $home, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_the_section_lists_active_homepage_locations_then_its_own_entries()
    {
        $this->location('Zz Uttara', 'active', 1);
        $this->location('Zz Hidden', 'active', 0);
        $this->location('Zz Closed', 'inactive', 1);
        $s = $this->section([['name' => 'zz uttara', 'map_location' => 'https://x'], ['name' => 'Zz Mirpur', 'map_location' => '#']]);

        $names = array_column($s->location_list, 'name');
        $this->assertContains('Zz Uttara', $names);
        $this->assertContains('Zz Mirpur', $names);
        $this->assertNotContains('Zz Hidden', $names);
        $this->assertNotContains('Zz Closed', $names);
        $this->assertNotContains('zz uttara', $names);   // same name shown once
        $this->assertLessThan(array_search('Zz Mirpur', $names), array_search('Zz Uttara', $names));
        $mirpur = $s->location_list[array_search('Zz Mirpur', $names)];
        $this->assertNull($mirpur['url']);   // '#' is not a link
        $this->assertSame(count($names), $s->item_count);
    }

    public function test_homepage_shows_them()
    {
        $this->location('Zz Panthapath', 'active', 1);
        $this->section([]);
        $this->get('/')->assertOk()->assertSee('Zz Panthapath')->assertSee('https://maps.app.goo.gl/zz');
    }

    public function test_admin_pages_explain_the_link()
    {
        $this->actingAs($this->admin());
        $s = $this->section([]);
        $this->location('Zz Gulshan', 'active', 1);
        $this->get('/admin/locations')->assertOk()->assertSee('Zz Our locations')->assertDontSee('isn’t displayed on the website');
        $this->get('/admin/sections/' . $s->id . '/data-input')->assertOk()->assertSee('Zz Gulshan');
    }
}
