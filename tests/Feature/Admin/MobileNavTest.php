<?php

namespace Tests\Feature\Admin;

use App\Support\MobileNav;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The floating bottom bar on phones and its editor (Admin → Website content → Mobile bar). */
class MobileNavTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        DB::table('business_settings')->where('type', MobileNav::SETTING)->delete();   // start from the defaults
    }

    private function labels($html)
    {
        preg_match_all('#class="pbmn__label">([^<]*)<#', $html, $m);
        return $m[1];
    }

    private function signedIn($studentId)
    {
        return $this->withSession(['id' => $studentId, 'api_token' => DB::table('students')->where('id', $studentId)->value('api_token')]);
    }

    public function test_default_bar_swaps_login_for_dashboard_after_login()
    {
        $html = $this->get('/notices')->assertOk()->getContent();
        $this->assertSame(['Home', 'Courses', 'Exams', 'Lectures', 'Login'], $this->labels($html));
        $this->assertStringContainsString('href="' . url('/student/free_exam') . '"', $html);
        $this->assertStringContainsString('href="' . url('/student/login') . '"', $html);

        $id = $this->student();
        $html = $this->signedIn($id)->get('/notices')->getContent();
        $this->assertSame(['Home', 'Courses', 'Exams', 'Lectures', 'Dashboard'], $this->labels($html));
        $this->assertStringContainsString('href="' . url('/exam/user/' . $id) . '"', $html);
        $this->assertStringContainsString('href="' . url('/student/profile/' . $id) . '"', $html);
        $this->assertStringNotContainsString('href="' . url('/student/login') . '"', substr($html, strpos($html, 'class="pbmn"')));
    }

    public function test_current_page_is_marked()
    {
        $html = $this->get('/')->getContent();
        $this->assertRegExp('#href="' . preg_quote(url('/'), '#') . '" class="pbmn__item is-current"\s+aria-current="page"#', $html);
        $links = MobileNav::forRequest(\Illuminate\Http\Request::create('/batches/category/3'), null);
        $this->assertTrue($links[1]['current']);   // Courses, also on its sub-pages
        $this->assertFalse($links[0]['current']);  // Home is the current page only on /
    }

    public function test_switched_off_bar_and_exam_pages_show_nothing()
    {
        MobileNav::save(false, MobileNav::defaults()['items']);
        $this->assertStringNotContainsString('class="pbmn"', $this->get('/notices')->getContent());

        MobileNav::save(true, MobileNav::defaults()['items']);
        $dir = sys_get_temp_dir() . '/mnav-views';
        @mkdir($dir);
        file_put_contents($dir . '/mnav_exam.blade.php', "@extends('layouts.register')\n@section('hide_mobile_nav', '1')\n@section('content') exam @endsection\n");
        file_put_contents($dir . '/mnav_page.blade.php', "@extends('layouts.register')\n@section('content') page @endsection\n");
        view()->addLocation($dir);
        $this->assertStringContainsString('class="pbmn"', view('mnav_page')->render());
        $this->assertStringNotContainsString('class="pbmn"', view('mnav_exam')->render());
        foreach (['user/question', 'website/question'] as $exam) {
            $this->assertStringContainsString("@section('hide_mobile_nav', '1')", file_get_contents(resource_path("views/$exam.blade.php")));
        }
    }

    public function test_admin_saves_items_and_refuses_what_does_not_fit()
    {
        $this->actingAs($this->admin());
        $this->get('/admin/mobile-nav')->assertOk()->assertSee('Mobile bar')->assertSee('Login → Dashboard after login');

        $row = function ($label, $dest, array $more = []) {
            return $more + ['label' => $label, 'dest' => $dest, 'icon' => 'home', 'show' => 'all', 'active' => '1'];
        };
        $this->post('/admin/mobile-nav', ['enabled' => '1', 'items' => [
            $row('Home', 'home'),
            $row('Help', 'custom', ['url' => 'javascript:alert(1)']),
        ]])->assertSessionHasErrors('items.1.url');   // the unsafe link is dropped, so the item has none

        $this->post('/admin/mobile-nav', ['enabled' => '1', 'items' => [
            $row('Home', 'home'), $row('Courses', 'courses'), $row('Exams', 'exams'), $row('Notices', 'notices'),
            $row('Books', 'books'), $row('Results', 'results', ['show' => 'student']),
        ]])->assertSessionHasErrors('items');          // six for logged-in students

        $this->post('/admin/mobile-nav', ['enabled' => '1', 'items' => [
            $row('Home', 'home'), $row('Courses', 'courses'), $row('Exams', 'exams'), $row('Notices', 'notices'),
            $row('Join', 'account', ['show' => 'guest', 'icon' => 'login']),
            $row('Results', 'results', ['show' => 'student', 'icon' => 'results']),
            $row('Help', 'custom', ['url' => 'wa.me/8801', 'active' => '0']),
        ]])->assertRedirect('/admin/mobile-nav')->assertSessionHasNoErrors();

        $config = MobileNav::config();
        $this->assertTrue($config['enabled']);
        $this->assertCount(7, $config['items']);
        $this->assertSame('https://wa.me/8801', $config['items'][6]['url']);
        $this->assertFalse($config['items'][6]['active']);

        $this->assertSame(['Home', 'Courses', 'Exams', 'Notices', 'Join'], $this->labels($this->get('/notices')->getContent()));
        $id = $this->student();
        $html = $this->signedIn($id)->get('/notices')->getContent();
        $this->assertSame(['Home', 'Courses', 'Exams', 'Notices', 'Results'], $this->labels($html));
        $this->assertStringContainsString('href="' . url('/my_exam_history/' . $id) . '"', $html);

        $this->post('/admin/mobile-nav', ['reset' => '1'])->assertRedirect();
        $this->assertSame(MobileNav::defaults(), MobileNav::config());
    }
}
