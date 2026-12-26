<?php

namespace Tests\Feature\Admin;

use App\SitePage;
use App\Support\FounderProfile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** About us → Founder: the profile from the CV, and a CV (PDF) the admin uploads, shown as a download button. */
class FounderCvTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    /** The About us form as it is now, so a save keeps every other field. */
    private function form(array $founder = [])
    {
        $s = [];
        foreach (SitePage::contentFor('about-us') as $key => $values) {
            foreach ($values as $name => $v) {
                if (in_array($name, ['photo', 'cv'], true)) continue;
                $s[$key][$name] = is_array($v) ? (isset($v[0]) && is_array($v[0]) ? $v : implode("\n", $v)) : (is_bool($v) ? ($v ? '1' : '') : $v);
            }
        }
        $s['founder'] = array_merge($s['founder'], $founder);
        return ['s' => $s];
    }

    public function test_admin_uploads_a_cv_and_the_founder_sections_offer_it()
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $this->get(route('admin.pages.edit', 'about-us'))->assertOk()->assertSee('CV (PDF)')->assertSee('No file yet')->assertSee('CV button text');

        $this->post(route('admin.pages.update', 'about-us'), $this->form(['cv' => UploadedFile::fake()->create('Dr Sarwer CV 2026.pdf', 300, 'application/pdf')]))
            ->assertRedirect(route('admin.pages.edit', 'about-us'))->assertSessionHas('success');
        $cv = SitePage::contentFor('about-us')['founder']['cv'];
        $this->assertRegExp('#^pages/files/dr-sarwer-cv-2026-[A-Za-z0-9]{6}\.pdf$#', $cv);
        Storage::disk('public')->assertExists($cv);

        $this->get('/about_us')->assertOk()->assertSee(FounderProfile::NAME)->assertSee('about-cv-btn')
            ->assertSee(asset('storage/' . $cv))->assertSee('Download full CV (PDF)');
        $this->get('/mentors')->assertOk()->assertSee(asset('storage/' . $cv));
        $this->get(route('admin.pages.edit', 'about-us'))->assertSee(basename($cv))->assertSee('Remove this file');

        // Remove it: the file goes and the button disappears
        $this->post(route('admin.pages.update', 'about-us'), $this->form(['cv_remove' => '1']))->assertSessionHas('success');
        $this->assertNull(SitePage::contentFor('about-us')['founder']['cv']);
        Storage::disk('public')->assertMissing($cv);
        $this->get('/about_us')->assertDontSee('about-cv-btn');
    }

    public function test_only_a_pdf_is_accepted()
    {
        Storage::fake('public');
        $this->actingAs($this->admin());
        $this->post(route('admin.pages.update', 'about-us'), $this->form(['cv' => UploadedFile::fake()->create('cv.docx', 50)]))
            ->assertSessionHasErrors('s.founder.cv');
        $this->assertNull(SitePage::contentFor('about-us')['founder']['cv']);
    }
}
