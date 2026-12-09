<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Categories: list with inactive ones, add/edit with validation, switch off, guarded delete. */
class CategoriesTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    private function category(array $over = [])
    {
        return DB::table('batch_categories')->insertGetId($over + ['name' => 'Zz Cat ' . uniqid(), 'slug' => 'zz-cat-' . uniqid(), 'type' => 'online', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_forms_render_without_raw_blade_and_without_errors_shown()
    {
        $this->get('/admin/batch-categories/create')->assertOk()->assertSee('Add category')
            ->assertDontSee('@error')->assertDontSee('@enderror')->assertDontSee('is-invalid');
        $id = $this->category(['name' => 'Zz Edit me']);
        $this->get('/admin/batch-categories/' . $id . '/edit')->assertOk()->assertSee('Zz Edit me')->assertDontSee('@error');
    }

    public function test_add_makes_the_address_name_and_validates()
    {
        $this->post('/admin/batch-categories', ['name' => 'Zz FCPS Part 1', 'type' => 'online', 'status' => 1])
            ->assertRedirect(route('admin.batch-categories.index'));
        $row = DB::table('batch_categories')->where('name', 'Zz FCPS Part 1')->first();
        $this->assertSame('zz-fcps-part-1', $row->slug);
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'category.create')->where('subject_id', $row->id)->exists());

        $this->post('/admin/batch-categories', ['name' => 'Zz FCPS Part 1', 'type' => 'online'])->assertSessionHasErrors('name');
        $this->post('/admin/batch-categories', ['name' => 'Zz Other', 'type' => 'space'])->assertSessionHasErrors('type');
        $this->post('/admin/batch-categories', ['name' => 'স্নাতকোত্তর', 'type' => 'online'])->assertRedirect();
        $this->assertStringStartsWith('category-', DB::table('batch_categories')->where('name', 'স্নাতকোত্তর')->value('slug'));
    }

    public function test_switching_off_works_and_inactive_categories_stay_listed()
    {
        $id = $this->category(['name' => 'Zz Switch off', 'slug' => 'zz-switch-off']);
        // the checkbox is unticked: nothing is sent for it
        $this->put('/admin/batch-categories/' . $id, ['name' => 'Zz Switch off', 'slug' => 'zz-switch-off', 'type' => 'offline'])
            ->assertRedirect(route('admin.batch-categories.index'));
        $row = DB::table('batch_categories')->where('id', $id)->first();
        $this->assertSame(0, (int) $row->status);
        $this->assertSame('offline', $row->type);

        $this->get('/admin/batch-categories?q=Zz Switch')->assertSee('Zz Switch off')->assertSee('Inactive');
        $this->get('/admin/batch-categories?status=inactive&q=Zz Switch')->assertSee('Zz Switch off');
        $this->get('/admin/batch-categories?status=active&q=Zz Switch')->assertDontSee('Zz Switch off');

        $this->put('/admin/batch-categories/' . $id, ['name' => 'Zz Switch off', 'slug' => 'zz-switch-off', 'type' => 'offline', 'status' => 1]);
        $this->assertSame(1, (int) DB::table('batch_categories')->where('id', $id)->value('status'));
        $this->put('/admin/batch-categories/' . $id, ['name' => 'Zz Switch off', 'slug' => 'zz-switch-off', 'type' => 'offline', 'parent_id' => $id])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_a_course_card_keeps_a_category_id_above_127()
    {
        // batchpackages.batch_category was TINYINT; ids above 127 were silently stored as 127.
        $id = DB::table('batchpackages')->insertGetId(['batch_id' => $this->batch(), 'title' => 'Zz card', 'batch_category' => 4000, 'created_at' => now(), 'updated_at' => now()]);
        $this->assertSame(4000, (int) DB::table('batchpackages')->where('id', $id)->value('batch_category'));
    }

    public function test_a_category_used_by_course_cards_is_not_deleted()
    {
        $used = $this->category(['name' => 'Zz Used']);
        DB::table('batchpackages')->insert(['batch_id' => $this->batch(), 'title' => 'Zz card', 'batch_category' => $used, 'created_at' => now(), 'updated_at' => now()]);
        $this->get('/admin/batch-categories?q=Zz Used')->assertSee('Zz Used');
        $this->delete('/admin/batch-categories/' . $used)->assertSessionHas('error');
        $this->assertTrue(DB::table('batch_categories')->where('id', $used)->exists());

        $parent = $this->category(['name' => 'Zz Parent']);
        $this->category(['name' => 'Zz Child', 'parent_id' => $parent]);
        $this->delete('/admin/batch-categories/' . $parent)->assertSessionHas('error');

        $free = $this->category(['name' => 'Zz Unused']);
        $this->delete('/admin/batch-categories/' . $free)->assertRedirect(route('admin.batch-categories.index'));
        $this->assertFalse(DB::table('batch_categories')->where('id', $free)->exists());
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'category.delete')->where('subject_id', $free)->exists());
    }

    public function test_an_inactive_category_is_hidden_on_the_website()
    {
        $on = $this->category(['name' => 'Zz Visible category']);
        $off = $this->category(['name' => 'Zz Hidden category', 'status' => 0]);
        foreach ([$on, $off] as $c) {
            DB::table('batchpackages')->insert(['batch_id' => $this->batch(), 'title' => 'Zz card ' . $c, 'batch_category' => $c,
                'showing_status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        \Illuminate\Support\Facades\Auth::logout();

        $this->get('/batches')->assertOk()->assertSee('Zz Visible category')->assertDontSee('Zz Hidden category')
            ->assertSee('Zz card ' . $off);   // its courses stay under All courses
        $this->get('/batches/category/' . $on)->assertOk();
        $this->get('/batches/category/' . $off)->assertRedirect('/batches');
    }
}
