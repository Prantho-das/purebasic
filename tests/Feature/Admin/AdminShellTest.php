<?php

namespace Tests\Feature\Admin;

use App\Support\AdminNav;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Tests\TestCase;

class AdminShellTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    protected function setUp()
    {
        parent::setUp();
        $this->actingAs($this->admin());
    }

    public function test_the_shell_marks_the_current_page_and_titles_it()
    {
        $html = $this->get('/admin/find-student?q=zzz-no-match')->assertOk()->getContent();

        $this->assertContains('<title>Students · Purebasic Admin</title>', $html);
        $this->assertRegExp('#<a class="ad-nav__link" href="[^"]*/admin/student_info"\s+aria-current="page"\s*>#', $html);
        $this->assertSame(1, preg_match_all('#class="ad-nav__link"[^>]*aria-current="page"#', $html));
        $this->assertContains('id="ad-confirm"', $html);
        $this->assertNotContains('sb-admin.min.js', $html);
    }

    public function test_every_sidebar_link_is_a_registered_get_route()
    {
        $router = app('router');
        foreach (AdminNav::groups() as $group) {
            foreach ($group['items'] as $item) {
                $path = parse_url($item['url'], PHP_URL_PATH);
                $route = $router->getRoutes()->match(Request::create($path, 'GET'));
                $this->assertNotNull($route, $item['title']);
                // Each item must also be the "current" item on its own page.
                $this->assertSame($item['title'], AdminNav::current(Request::create($path, 'GET'))['title'], $path);
            }
        }
    }

    public function test_search_by_exact_id_opens_the_profile()
    {
        $id = $this->student(['name' => 'Exact Id Person']);

        $this->get('/admin/find-student?q=' . $id)->assertRedirect('/admin/student_info/' . $id);
    }

    public function test_search_by_name_mobile_and_email_lists_matches_including_archived()
    {
        $a = $this->student(['name' => 'Quokka Fixture', 'mobile' => '01999123456', 'email' => 'q1@example.test']);
        $b = $this->student(['name' => 'Other Person', 'mobile' => '01888000000', 'email' => 'quokka.mail@example.test', 'status' => '0']);

        $html = $this->get('/admin/find-student?q=quokka')->assertOk()->getContent();
        $this->assertContains('/admin/student_info/' . $a, $html);
        $this->assertContains('/admin/student_info/' . $b, $html);
        $this->assertContains('Archived', $html);

        $html = $this->get('/admin/find-student?q=' . urlencode('+880 1999-123'))->assertOk()->getContent();
        $this->assertContains('/admin/student_info/' . $a, $html);
        $this->assertNotContains('/admin/student_info/' . $b, $html);
    }

    public function test_like_wildcards_in_the_query_are_literal()
    {
        $this->student(['name' => 'Wildcard Fixture']);

        $html = $this->get('/admin/find-student?q=' . urlencode('%'))->assertOk()->getContent();
        $this->assertNotContains('Wildcard Fixture', $html);
        $this->assertContains('No students match', $html);
    }

    public function test_empty_search_goes_to_the_student_list()
    {
        $this->get('/admin/find-student?q=')->assertRedirect('/admin/student_info');
    }
    /** The layout closes .ad-page itself, so a view must not leave a <div> open or close one too many. */
    public function test_every_admin_view_balances_its_divs()
    {
        $bad = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views/admin')));
        foreach ($it as $file) {
            if (substr($file->getFilename(), -10) !== '.blade.php') {
                continue;
            }
            $src = file_get_contents($file->getPathname());
            if (!preg_match("/@extends\(\s*['\"]layouts\.admin['\"]/", $src)
                || !preg_match("/@section\(\s*['\"]content['\"]\s*\)(.*?)@(endsection|stop)/s", $src, $m)) {
                continue;
            }
            $body = preg_replace(['/\{\{--.*?--\}\}/s', '/<script\b.*?<\/script>/is', '/<!--.*?-->/s'], '', $m[1]);
            $diff = preg_match_all('/<div\b/i', $body) - preg_match_all('/<\/div\s*>/i', $body);
            if ($diff !== 0) {
                $bad[] = str_replace(resource_path('views') . DIRECTORY_SEPARATOR, '', $file->getPathname()) . ' (' . sprintf('%+d', $diff) . ')';
            }
        }
        $this->assertSame([], $bad, 'Views with unbalanced <div>s');
    }
}
