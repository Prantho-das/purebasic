<?php

namespace Tests\Feature\Admin;

use App\Menu;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Menu: each item is for everyone, only visitors who aren't logged in, or only logged-in students. */
class MenuVisibilityTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function item($name, $visibility, array $over = [])
    {
        return DB::table('menus')->insertGetId($over + [
            'name' => $name, 'slug' => 'zz-' . strtolower(str_replace(' ', '-', $name)) . '-' . uniqid(), 'menu_type' => 'header',
            'sort_order' => 900, 'link_type' => 'custom', 'custom_url' => '/zz-' . strtolower(str_replace(' ', '-', $name)),
            'is_active' => 1, 'visibility' => $visibility, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_header_shows_items_by_login_state()
    {
        $this->item('Zz Everyone', 'all');
        $this->item('Zz Login here', 'guest');
        $parent = $this->item('Zz My area', 'student');
        $this->item('Zz My exams', 'student', ['parent_id' => $parent]);
        $open = $this->item('Zz Resources', 'all');
        $this->item('Zz Join now', 'guest', ['parent_id' => $open]);
        $this->item('Zz Members files', 'student', ['parent_id' => $open]);

        $guest = $this->get('/about_us')->assertOk()->getContent();
        foreach (['Zz Everyone', 'Zz Login here', 'Zz Resources', 'Zz Join now'] as $seen) {
            $this->assertContains($seen, $guest);
        }
        foreach (['Zz My area', 'Zz My exams', 'Zz Members files'] as $hidden) {
            $this->assertNotContains($hidden, $guest);
        }

        $student = $this->student();
        $html = $this->withSession(['id' => $student])->get('/about_us')->assertOk()->getContent();
        foreach (['Zz Everyone', 'Zz My area', 'Zz My exams', 'Zz Resources', 'Zz Members files'] as $seen) {
            $this->assertContains($seen, $html);
        }
        foreach (['Zz Login here', 'Zz Join now'] as $hidden) {
            $this->assertNotContains($hidden, $html);
        }
    }

    public function test_admin_sets_who_sees_an_item()
    {
        $this->actingAs($this->admin());
        $id = $this->item('Zz Quick', 'all');
        $this->get(route('admin.menus.index'))->assertOk()->assertSee('Who sees it')->assertSee(route('admin.menus.visibility', $id));

        $this->post(route('admin.menus.visibility', $id), ['visibility' => 'guest'])
            ->assertRedirect(route('admin.menus.index') . '#menu-' . $id)->assertSessionHas('success');
        $this->assertSame('guest', Menu::find($id)->visibility);
        $this->post(route('admin.menus.visibility', $id), ['visibility' => 'nobody'])->assertSessionHasErrors('visibility');
        $this->assertSame('guest', Menu::find($id)->visibility);

        // the edit form keeps it, and a new item defaults to everyone
        $this->get(route('admin.menus.edit', $id))->assertOk()->assertSee('Only when not logged in');
        $form = ['name' => 'Zz Form item', 'slug' => 'zz-form-item-' . uniqid(), 'menu_type' => 'header', 'sort_order' => 5,
            'link_type' => 'custom', 'custom_url' => '/zz', 'is_active' => 1];
        $this->post(route('admin.menus.store'), $form)->assertSessionHasNoErrors();
        $new = Menu::where('name', 'Zz Form item')->first();
        $this->assertSame('all', $new->visibility);
        $this->put(route('admin.menus.update', $new->id), ['visibility' => 'student'] + $form)->assertSessionHasNoErrors();
        $this->assertSame('student', $new->fresh()->visibility);
    }
}
