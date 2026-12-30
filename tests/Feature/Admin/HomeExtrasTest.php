<?php

namespace Tests\Feature\Admin;

use App\HomeSection;
use App\Support\PopupNotice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Homepage: the "Go To My Courses" hero button (logged-in students only) and the popup notice. */
class HomeExtrasTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function hero()
    {
        DB::table('home_sections')->update(['is_active' => 0]);
        DB::table('home_sections')->insert(['title' => 'Zz Hero', 'section_type' => 'hero_intro', 'is_active' => 1, 'order_num' => -20,
            'dynamic_data' => json_encode(['settings' => ['btn1_text' => 'Zz See ongoing batches', 'btn1_link' => '#batches'], 'items' => []]),
            'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_my_courses_button_shows_only_for_a_logged_in_student()
    {
        $this->hero();
        $this->get('/')->assertOk()->assertSee('Zz See ongoing batches')->assertDontSee('Go To My Courses');

        $s = $this->student();
        $this->withSession(['id' => $s, 'api_token' => DB::table('students')->where('id', $s)->value('api_token')])
            ->get('/')->assertOk()->assertSee('Go To My Courses')->assertSee(url('/student/profile/' . $s) . '#courses');
    }

    public function test_admin_adds_a_picture_popup_and_the_homepage_shows_only_the_picture()
    {
        $this->actingAs($this->admin());
        DB::table('popup_notices')->update(['is_active' => 0]);
        $this->get('/admin/popup-notices')->assertOk();
        $this->get('/admin/popup-notices/create')->assertOk()->assertSee('value="3"', false)->assertSee('Popup picture')->assertDontSee('name="body"', false);
        $this->post('/admin/popup-notices', ['title' => 'Zz Admission open', 'image' => UploadedFile::fake()->image('poster.jpg', 1080, 1350),
            'button_link' => '/batches', 'times_per_day' => 3, 'audience' => 'all', 'starts_on' => date('Y-m-d'), 'is_active' => 1])
            ->assertRedirect(route('admin.popup-notices.index'));
        $p = DB::table('popup_notices')->where('title', 'Zz Admission open')->first();
        $this->files[] = public_path('uploads/popup/' . $p->image);
        $this->assertSame(3, (int) $p->times_per_day);
        $this->assertNull($p->body);
        $this->assertFileExists(public_path('uploads/popup/' . $p->image));
        $this->assertSame($p->id, PopupNotice::current()->id);
        $this->get('/admin/popup-notices')->assertSee('uploads/popup/' . $p->image)->assertSee('Opens /batches');

        $html = $this->get('/')->assertOk()->assertSee('pb_popup_' . $p->id, false)->getContent();
        $this->assertContains('data-src="' . asset('uploads/popup/' . $p->image) . '"', $html);
        $this->assertContains('aria-label="Zz Admission open"', $html);
        $this->assertContains('href="' . url('/batches') . '"', $html);
        $this->assertNotContains('pb-pop__title', $html);
        $this->assertContains('class="pb-pop__link"', $html);

        // editing keeps the picture when no new one is chosen
        $this->post('/admin/popup-notices/' . $p->id, ['title' => 'Zz Admission open', 'button_link' => '', 'times_per_day' => 2, 'audience' => 'all', 'is_active' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame($p->image, $this->row('popup_notices', $p->id)->image);
        $this->assertNotContains('class="pb-pop__link"', $this->get('/')->getContent());

        $this->post('/admin/popup-notices/' . $p->id . '/toggle');
        $this->assertNull(PopupNotice::current());
        $this->get('/')->assertDontSee('pb_popup_' . $p->id, false);
    }

    public function test_popup_needs_a_picture_and_a_safe_link()
    {
        $this->actingAs($this->admin());
        $this->post('/admin/popup-notices', ['title' => 'Zz Empty', 'times_per_day' => 3, 'audience' => 'all'])->assertSessionHasErrors('image');
        $this->post('/admin/popup-notices', ['title' => 'Zz Link', 'image' => UploadedFile::fake()->image('a.png'), 'button_link' => 'javascript:alert(1)',
            'times_per_day' => 3, 'audience' => 'all'])->assertSessionHasErrors('button_link');
    }

    public function test_an_old_popup_without_a_picture_is_not_shown()
    {
        DB::table('popup_notices')->update(['is_active' => 0]);
        DB::table('popup_notices')->insert(['title' => 'Zz Text only', 'body' => 'x', 'times_per_day' => 2, 'audience' => 'all', 'is_active' => 1,
            'created_at' => now(), 'updated_at' => now()]);
        $this->assertNull(PopupNotice::current());
        $this->get('/')->assertDontSee('Zz Text only');
        $this->actingAs($this->admin());
        $this->get('/admin/popup-notices')->assertSee('No picture: this popup is not shown');
    }

    public function test_student_only_popup_is_hidden_from_guests()
    {
        DB::table('popup_notices')->update(['is_active' => 0]);
        DB::table('popup_notices')->insert(['title' => 'Zz Students only', 'image' => 'zz_fixture.jpg', 'times_per_day' => 2, 'audience' => 'student', 'is_active' => 1,
            'created_at' => now(), 'updated_at' => now()]);
        $this->get('/')->assertDontSee('Zz Students only');
        $s = $this->student();
        $this->withSession(['id' => $s, 'api_token' => DB::table('students')->where('id', $s)->value('api_token')])->get('/')->assertSee('Zz Students only');
    }

    private $files = [];

    protected function tearDown()
    {
        foreach ($this->files as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }
}
