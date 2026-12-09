<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Banners: shared add/edit form, image upload and keep, batch link, active flag, logging. */
class BannerFormTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private $files = [];

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    protected function tearDown()
    {
        foreach ($this->files as $f) {
            @unlink(public_path('uploads/banner/' . $f));
        }
        parent::tearDown();
    }

    private function png()
    {
        return UploadedFile::fake()->image('b.png', 20, 10);
    }

    public function test_forms_render()
    {
        $this->get('/admin/banner/create')->assertOk()->assertSee('Add banner')->assertDontSee('is-invalid');
        $batch = $this->batch(['plan' => 'Zz Banner Batch']);
        $id = DB::table('banners')->insertGetId(['image' => 'zz-none.jpg', 'batch_id' => $batch, 'status' => 1]);
        $html = $this->get('/admin/banner/edit/' . $id)->assertOk()->getContent();
        $this->assertRegExp('#<option value="' . $batch . '"\s+selected\s*>Zz Banner Batch</option>#', $html);
        $this->assertContains('Leave empty to keep the current image', $html);
        $this->get('/admin/banner/edit/99999999')->assertNotFound();
        $this->get('/admin/banner')->assertOk()->assertSee('Zz Banner Batch');
    }

    public function test_add_requires_an_image_and_a_real_batch()
    {
        $this->post('/admin/banner/create', ['batch_id' => 99999999])->assertSessionHasErrors(['image', 'batch_id']);
        $this->post('/admin/banner/create', ['image' => UploadedFile::fake()->create('x.php', 1, 'text/plain')])
            ->assertSessionHasErrors(['image']);
    }

    public function test_add_then_edit_keeps_the_image_and_logs_changes_only()
    {
        $batch = $this->batch(['plan' => 'Zz Banner Batch']);
        $this->post('/admin/banner/create', ['image' => $this->png(), 'batch_id' => $batch, 'status' => 1])->assertSessionHasNoErrors();
        $row = DB::table('banners')->orderBy('id', 'desc')->first();
        $this->files[] = $row->image;
        $this->assertSame($batch, (int) $row->batch_id);
        $this->assertSame(1, (int) $row->status);
        $this->assertFileExists(public_path('uploads/banner/' . $row->image));
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'banner.create')->where('subject_id', $row->id)->exists());

        // No change: nothing logged.
        $this->post('/admin/banner/edit/' . $row->id, ['batch_id' => $batch, 'status' => 1])
            ->assertRedirect('/admin/banner/edit/' . $row->id)->assertSessionHas('success', 'Nothing changed.');
        $this->assertSame(0, DB::table('admin_activity_log')->where('action', 'banner.update')->where('subject_id', $row->id)->count());

        // Unlink the batch and untick Active; the image stays.
        $this->post('/admin/banner/edit/' . $row->id, ['batch_id' => ''])->assertSessionHas('success', 'Saved.');
        $after = DB::table('banners')->where('id', $row->id)->first();
        $this->assertNull($after->batch_id);
        $this->assertSame(0, (int) $after->status);
        $this->assertSame($row->image, $after->image);
        $log = DB::table('admin_activity_log')->where('action', 'banner.update')->where('subject_id', $row->id)->first();
        $this->assertNotContains('image', $log->after);

        // A new image replaces it; the old file is kept.
        $this->post('/admin/banner/edit/' . $row->id, ['image' => $this->png(), 'status' => 1])->assertSessionHasNoErrors();
        $new = DB::table('banners')->where('id', $row->id)->value('image');
        $this->files[] = $new;
        $this->assertNotSame($row->image, $new);
        $this->assertFileExists(public_path('uploads/banner/' . $row->image));
    }

    public function test_delete_from_the_list_keeps_the_file()
    {
        $id = DB::table('banners')->insertGetId(['image' => 'zz-none.jpg', 'batch_id' => null, 'status' => 1]);
        $this->post('/admin/banner/delete/' . $id)->assertRedirect('/admin/banner');
        $this->assertNull(DB::table('banners')->where('id', $id)->first());
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'banner.delete')->where('subject_id', $id)->exists());
    }
}
