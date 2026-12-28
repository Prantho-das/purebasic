<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Admin → Website content → Static pages: HTML an admin pastes, published at /{slug} by the fallback route. */
class StaticPagesTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    const FULL = "<!DOCTYPE html>\n<html><head><title>Zz Offer</title></head><body><h1>Zz offer page</h1><script>var zz = 1 < 2;</script></body></html>";

    private function save(array $over = [], $id = null)
    {
        return $this->post($id ? route('admin.static-pages.update', $id) : route('admin.static-pages.store'),
            $over + ['title' => 'Zz Offer 2027', 'slug' => '', 'html' => self::FULL, 'layout' => 'full', 'status' => 1]);
    }

    private function signOut()
    {
        Auth::guard('web')->logout();
    }

    public function test_admin_publishes_a_full_html_page_at_its_own_address()
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.static-pages.index'))->assertOk()->assertSee('No static pages yet');
        $this->get(route('admin.static-pages.create'))->assertOk()->assertSee('New static page');

        $this->save()->assertSessionHasNoErrors();
        $page = DB::table('static_pages')->where('title', 'Zz Offer 2027')->first();
        $this->assertSame('zz-offer-2027', $page->slug);   // made from the title
        $this->assertSame(self::FULL, $page->html);
        $this->get(route('admin.static-pages.index'))->assertOk()->assertSee('/zz-offer-2027')->assertSee('Published');
        $this->get(route('admin.static-pages.edit', $page->id))->assertOk()->assertSee(e(self::FULL), false);

        $this->signOut();
        $res = $this->get('/zz-offer-2027')->assertOk();
        $this->assertSame(self::FULL, $res->getContent());   // exactly as pasted
        $this->assertSame('all', $res->headers->get('X-Robots-Tag'));
        $this->get('/zz-offer-2028')->assertNotFound();
        $this->get('/zz-offer-2027/more')->assertNotFound();
        $this->get('/ZZ-OFFER-2027')->assertNotFound();
    }

    public function test_site_layout_wraps_the_html_in_the_menu_and_footer()
    {
        $this->actingAs($this->admin());
        $this->save(['title' => 'Zz Inside', 'slug' => 'zz-inside', 'layout' => 'site', 'html' => '<section class="zz-box">Zz inside text</section>', 'meta_description' => 'Zz about it'])
            ->assertSessionHasNoErrors();
        $this->signOut();
        $html = $this->get('/zz-inside')->assertOk()->getContent();
        $this->assertContains('<section class="zz-box">Zz inside text</section>', $html);
        $this->assertContains('<title>Zz Inside · Pure Basic</title>', $html);
        $this->assertContains('<meta name="description" content="Zz about it">', $html);
        $this->assertContains('</footer>', $html);

        // a whole document can't go inside the site layout
        $this->actingAs($this->admin());
        $this->save(['title' => 'Zz Doc', 'slug' => 'zz-doc', 'layout' => 'site'])->assertSessionHasErrors('layout');
    }

    public function test_draft_is_only_for_admins()
    {
        $this->actingAs($this->admin());
        $this->save(['slug' => 'zz-draft', 'status' => 0])->assertSessionHasNoErrors();
        $res = $this->get('/zz-draft')->assertOk();
        $this->assertContains('<body><div style="position:sticky', $res->getContent());   // preview bar
        $this->assertSame('noindex, nofollow', $res->headers->get('X-Robots-Tag'));
        $this->signOut();
        $this->get('/zz-draft')->assertNotFound();
    }

    public function test_address_must_be_free_and_valid()
    {
        $this->actingAs($this->admin());
        $this->save(['slug' => 'about_us'])->assertSessionHasNoErrors();   // becomes about-us…
        $this->assertSame('about-us', DB::table('static_pages')->value('slug'));
        DB::table('static_pages')->delete();

        foreach (['contact', 'admin', 'login', 'assets', 'uploads'] as $taken) {   // a route, reserved words, public folders
            $this->save(['slug' => $taken])->assertSessionHasErrors('slug');
        }
        $this->save(['slug' => '', 'title' => '!!!'])->assertSessionHasErrors('slug');
        $this->save(['slug' => 'zz-one'])->assertSessionHasNoErrors();
        $this->save(['slug' => 'zz-one', 'title' => 'Zz two'])->assertSessionHasErrors('slug');   // already a static page
        $this->save(['slug' => 'zz-empty', 'html' => ' ', 'status' => 1])->assertSessionHasErrors('html');
        $this->assertSame(1, DB::table('static_pages')->count());
    }

    public function test_edit_rename_upload_and_delete()
    {
        $this->actingAs($this->admin());
        $this->save(['slug' => 'zz-old'])->assertSessionHasNoErrors();
        $id = DB::table('static_pages')->value('id');

        $path = tempnam(sys_get_temp_dir(), 'zzsp');
        file_put_contents($path, "\xEF\xBB\xBF<p>Zz from file</p>");
        $file = new UploadedFile($path, 'page.html', 'text/html', null, true);
        $this->save(['slug' => 'zz-new', 'html_file' => $file, 'layout' => 'site'], $id)
            ->assertRedirect(route('admin.static-pages.edit', $id))->assertSessionHas('success');
        $page = DB::table('static_pages')->find($id);
        $this->assertSame(['zz-new', '<p>Zz from file</p>'], [$page->slug, $page->html]);
        $this->save(['slug' => 'zz-new', 'html' => '<p>Zz from file</p>', 'layout' => 'site'], $id)->assertSessionHas('success', 'Nothing changed.');

        $this->signOut();
        $this->get('/zz-old')->assertNotFound();
        $this->get('/zz-new')->assertOk()->assertSee('Zz from file');

        $this->actingAs($this->admin());
        $this->post(route('admin.static-pages.destroy', $id))->assertRedirect(route('admin.static-pages.index'));
        $this->assertNull(DB::table('static_pages')->find($id));
        $this->assertTrue(DB::table('admin_activity_log')->where('action', 'static_page.delete')->where('subject_id', $id)->exists());
        $this->get('/zz-new')->assertNotFound();
    }

    public function test_large_html_files_and_clear_upload_errors()
    {
        $this->actingAs($this->admin());
        $upload = function ($name, $bytes) {
            $path = tempnam(sys_get_temp_dir(), 'zzsp');
            file_put_contents($path, '<p>Zz big</p>' . str_repeat('a', $bytes));
            return new UploadedFile($path, $name, 'text/html', null, true);
        };

        // 3 MB (over the old 2 MB limit) is fine
        $this->save(['slug' => 'zz-big', 'html' => '', 'html_file' => $upload('big.html', 3 * 1048576)])->assertSessionHasNoErrors();
        $this->assertSame(3 * 1048576 + 13, strlen(DB::table('static_pages')->where('slug', 'zz-big')->value('html')));

        $this->save(['slug' => 'zz-huge', 'html_file' => $upload('huge.html', 10485760)])->assertSessionHasErrors('html_file');
        $this->save(['slug' => 'zz-pdf', 'html_file' => $upload('page.pdf', 10)])->assertSessionHasErrors('html_file');

        // the error is listed once
        $res = $this->followingRedirects()->from(route('admin.static-pages.create'))->save(['slug' => 'zz-pdf2', 'html_file' => $upload('page.pdf', 10)]);
        $this->assertSame(1, substr_count($res->getContent(), 'Nothing was saved'));
        $this->assertSame(0, DB::table('static_pages')->whereIn('slug', ['zz-huge', 'zz-pdf', 'zz-pdf2'])->count());
    }

    public function test_unknown_addresses_still_get_the_normal_404()
    {
        $this->get('/zz-nothing-here')->assertNotFound();
        $this->get('/zz/deep/path')->assertNotFound();
    }
}
