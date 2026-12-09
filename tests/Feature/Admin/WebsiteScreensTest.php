<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WebsiteScreensTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_notice_list_filters_and_delete_is_logged_with_its_history()
    {
        $batch = $this->batch();
        $a = DB::table('notices')->insertGetId(['name' => 'Zz live class', 'batch_id' => (string) $batch, 'notice' => 'Join now', 'status' => 1]);
        $b = DB::table('notices')->insertGetId(['name' => 'Zz website notice', 'batch_id' => 'public', 'notice' => 'Hello', 'status' => 1]);
        DB::table('notification_history')->insert(['notice_id' => $a, 'user_id' => $this->student()]);

        $ids = function ($url) {
            return $this->get($url)->assertOk()->viewData('notic')->pluck('id')->map('intval')->sort()->values()->all();
        };
        $this->assertSame([$a, $b], $ids('/admin/all/notice?q=Zz'));
        $this->assertSame([$b], $ids('/admin/all/notice?q=Zz&batch=public'));
        $this->assertSame([$a], $ids('/admin/all/notice?batch=' . $batch));
        $this->assertSame(1, (int) $this->get('/admin/all/notice?batch=' . $batch)->viewData('notic')->first()->sent);

        $this->post('/admin/delete/notice/' . $a)->assertSessionHas('success');
        $this->assertNull($this->row('notices', $a));
        $this->assertSame(0, DB::table('notification_history')->where('notice_id', $a)->count());
        $log = DB::table('admin_activity_log')->where('action', 'notice.delete')->where('subject_id', $a)->first();
        $this->assertContains('Zz live class', $log->before);
        $this->assertContains('notification_history', $log->before);
    }

    public function test_downloads_archive_and_restore()
    {
        $id = DB::table('visitors')->insertGetId(['sl' => '1', 'name' => 'Zz Download', 'url' => 'https://example.test/x', 'image' => '', 'status' => 1]);
        $this->post('/admin/books/archive/' . $id)->assertSessionHas('success');
        $this->assertSame(0, (int) $this->row('visitors', $id)->status);
        $this->assertTrue($this->get('/admin/books?tab=archived')->viewData('books')->contains('id', $id));
        $this->post('/admin/books/restore/' . $id)->assertSessionHas('success');
        $this->assertSame(1, (int) $this->row('visitors', $id)->status);
    }

    public function test_book_delete_keeps_the_image_file_and_logs_the_row()
    {
        $file = 'zz-test-cover-' . uniqid() . '.jpg';
        $path = public_path('uploads/book/' . $file);
        @mkdir(dirname($path), 0777, true);
        file_put_contents($path, 'x');
        try {
            $id = DB::table('books')->insertGetId(['title' => 'Zz Book', 'name' => $file, 'status' => 1]);
            $this->post('/admin/delete/book/' . $id)->assertSessionHas('success');
            $this->assertNull($this->row('books', $id));
            $this->assertFileExists($path);
            $this->assertSame(1, DB::table('admin_activity_log')->where('action', 'book.delete')->where('subject_id', $id)->count());
        } finally {
            @unlink($path);
        }
    }

    public function test_banner_and_help_lists_render()
    {
        $this->get('/admin/banner')->assertOk()->assertSee('Banners');
        $this->get('/admin/help')->assertOk()->assertSee('Help videos')->assertDontSee('Batch Duration');
        $this->get('/admin/all/books')->assertOk();
    }
    public function test_site_settings_save_with_empty_fields()
    {
        // empty inputs arrive as null; business_settings.value is NOT NULL (this used to be a 500)
        $this->post('/admin/site-settings', ['site_phone' => '+880 1700-000000', 'site_email' => '', 'site_description' => ''])
            ->assertSessionHas('success');
        $this->assertSame('+880 1700-000000', DB::table('business_settings')->where('type', 'site_phone')->value('value'));
        $this->assertSame('', DB::table('business_settings')->where('type', 'site_email')->value('value'));
        $this->get('/admin/site-settings')->assertOk()->assertSee('+880 1700-000000');
    }
}
