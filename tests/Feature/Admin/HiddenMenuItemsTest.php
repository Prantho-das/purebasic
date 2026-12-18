<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** A menu item switched off in Admin → Menu is not on the website, sub-items included. */
class HiddenMenuItemsTest extends TestCase
{
    use DatabaseTransactions;

    private function item($type, $name, $active, $parent = null)
    {
        return DB::table('menus')->insertGetId(['name' => $name, 'slug' => str_slug($name) . uniqid(), 'menu_type' => $type, 'parent_id' => $parent,
            'link_type' => 'custom', 'custom_url' => '/' . str_slug($name), 'is_active' => $active, 'sort_order' => 1,
            'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_hidden_sub_items_are_not_shown_in_footers_or_headers()
    {
        foreach (['footer', 'header'] as $type) {
            $parent = $this->item($type, "Zz $type group", 1);
            $this->item($type, "Zz shown $type child", 1, $parent);
            $this->item($type, "Zz hidden $type child", 0, $parent);
            $this->item($type, "Zz hidden $type root", 0);
        }

        foreach (['/', '/student/login'] as $page) {   // new homepage layout and the older site layout
            $html = $this->get($page)->assertOk()->getContent();
            foreach (['footer', 'header'] as $type) {
                $this->assertStringContainsString("Zz shown $type child", $html, "$page $type");
                $this->assertStringNotContainsString("Zz hidden $type child", $html, "$page $type");
                $this->assertStringNotContainsString("Zz hidden $type root", $html, "$page $type");
            }
        }
    }
}
