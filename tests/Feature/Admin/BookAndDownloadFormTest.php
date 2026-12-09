<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Books and Downloads: shared add/edit forms, files kept on replace, validation, change-only logging. */
class BookAndDownloadFormTest extends TestCase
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
            @unlink(public_path($f));
        }
        parent::tearDown();
    }

    private function png()
    {
        return UploadedFile::fake()->image('c.png', 20, 30);
    }

    public function test_book_forms_render_and_view_redirects()
    {
        $this->get('/admin/add/book')->assertOk()->assertSee('Add book')->assertDontSee('is-invalid');
        $id = DB::table('books')->insertGetId(['title' => 'Zz Book', 'name' => 'zz-none.jpg', 'status' => 1]);
        $this->get('/admin/edit/book/' . $id)->assertOk()->assertSee('Leave empty to keep the current photo');
        $this->get('/admin/view/book/' . $id)->assertRedirect('/admin/edit/book/' . $id);
        $this->get('/admin/edit/book/99999999')->assertNotFound();
    }

    public function test_book_add_and_replace_photo_keeps_the_old_file()
    {
        $this->post('/admin/add/book', ['title' => ''])->assertSessionHasErrors(['title', 'photo']);
        $this->post('/admin/add/book', ['title' => 'Zz Book', 'photo' => UploadedFile::fake()->create('x.php', 1, 'text/plain')])
            ->assertSessionHasErrors(['photo']);

        $this->post('/admin/add/book', ['title' => ' Zz Book ', 'photo' => $this->png()])->assertSessionHasNoErrors();
        $row = DB::table('books')->orderBy('id', 'desc')->first();
        $this->files[] = 'uploads/book/' . $row->name;
        $this->assertSame('Zz Book', $row->title);
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'book.create')->where('subject_id', $row->id)->exists());

        $this->post('/admin/edit/book/' . $row->id, ['title' => 'Zz Book'])->assertSessionHas('success', 'Nothing changed.');
        $this->post('/admin/edit/book/' . $row->id, ['title' => 'Zz Book', 'photo' => $this->png()])
            ->assertRedirect('/admin/edit/book/' . $row->id)->assertSessionHas('success', 'Saved.');
        $new = DB::table('books')->where('id', $row->id)->value('name');
        $this->files[] = 'uploads/book/' . $new;
        $this->assertNotSame($row->name, $new);
        $this->assertFileExists(public_path('uploads/book/' . $row->name));   // the old cover was deleted before
        $log = DB::table('admin_activity_log')->where('action', 'book.update')->where('subject_id', $row->id)->first();
        $this->assertNotContains('title', $log->after);
    }

    public function test_download_add_and_edit()
    {
        $this->get('/admin/books/add')->assertOk()->assertSee('Add download link');
        $this->post('/admin/books/uploads', ['name' => '', 'url' => 'drive.google.com/x', 'sl' => 'x'])
            ->assertSessionHasErrors(['name', 'url', 'sl']);

        $this->post('/admin/books/uploads', ['name' => 'Zz Notes', 'url' => 'https://example.com/a', 'sl' => '7'])->assertSessionHasNoErrors();
        $row = DB::table('visitors')->where('name', 'Zz Notes')->first();
        $this->assertSame(1, (int) $row->status);
        $this->assertNull($row->image);
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'download.create')->where('subject_id', $row->id)->exists());

        $this->get('/admin/books/edit/' . $row->id)->assertOk()->assertSee('Zz Notes');
        $this->post('/admin/books/edit/' . $row->id, ['name' => 'Zz Notes', 'url' => 'https://example.com/a', 'sl' => '7'])
            ->assertSessionHas('success', 'Nothing changed.');
        $this->post('/admin/books/edit/' . $row->id, ['name' => 'Zz Notes 2', 'url' => 'https://example.com/a', 'sl' => '7', 'image' => $this->png()])
            ->assertRedirect('/admin/books/edit/' . $row->id);
        $after = DB::table('visitors')->where('id', $row->id)->first();
        $this->files[] = 'uploads/user/' . $after->image;
        $this->assertSame('Zz Notes 2', $after->name);
        $this->assertNotNull($after->image);
        $log = DB::table('admin_activity_log')->where('action', 'download.update')->where('subject_id', $row->id)->first();
        $this->assertNotContains('"url"', $log->after);
        $this->get('/admin/books/edit/99999999')->assertNotFound();
    }
}
