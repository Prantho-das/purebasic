<?php

namespace Tests\Feature\Admin;

use App\HomeSection;
use App\Support\HomeBatchFinder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** New homepage design: structured sections, their admin editor and the public page. */
class NewHomeDesignTest extends TestCase
{
    use DatabaseTransactions, AdminFixtures;

    private function section($type, $title, array $settings, array $items, $order = -10)
    {
        $id = DB::table('home_sections')->insertGetId(['title' => $title, 'section_type' => $type, 'is_active' => 1, 'order_num' => $order,
            'dynamic_data' => json_encode(['settings' => $settings, 'items' => $items]), 'created_at' => now(), 'updated_at' => now()]);
        return HomeSection::find($id);
    }

    private function course($title, $category, $fee = '3000 tk / 1 year', $show = 1)
    {
        $batchId = DB::table('memberships')->insertGetId(['plan' => $title, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('batchpackages')->insert(['batch_id' => $batchId, 'title' => $title, 'fild_1' => 'For zz students', 'fild_2' => $fee,
            'fild_3' => '6 months', 'showing_status' => $show, 'batch_category' => $category, 'created_at' => now(), 'updated_at' => now()]);
        return $batchId;
    }

    public function test_fee_text_becomes_price_and_note_without_inventing_numbers()
    {
        $this->assertSame(['price' => '৳7,500', 'note' => '৳12,000 with lecture notes'],
            HomeBatchFinder::fee('7500 Taka ( Without Lecture Notes ); 12000 Taka ( With Lecture Notes )'));
        $this->assertSame(['price' => '৳3,000', 'note' => '1 year'], HomeBatchFinder::fee('3000 tk / 1 year'));
        // No currency named: shown as written, no headline price.
        $text = 'Davidson + Biostatistics + 6 Paper Finals';
        $this->assertSame(['price' => '', 'note' => $text], HomeBatchFinder::fee($text));
        $this->assertSame(['price' => '', 'note' => ''], HomeBatchFinder::fee('null'));
    }

    public function test_tracks_group_website_courses_by_category()
    {
        DB::table('batchpackages')->update(['showing_status' => 0]);
        $cat = DB::table('batch_categories')->insertGetId(['name' => 'Zz Postgraduate', 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->course('Zz Dental Batch', $cat);
        $this->course('Zz Medical Batch', 987654);
        $this->course('Zz Hidden Batch', $cat, '500 tk', 0);
        $s = $this->section('batch_finder', 'Find your next batch', [], [
            ['name' => 'Medicine', 'sub' => '', 'icon' => 'medicine', 'categories' => [987654]],
            ['name' => 'Dentistry', 'sub' => '', 'icon' => 'tooth', 'categories' => [$cat]],
            ['name' => 'BCS', 'sub' => '', 'icon' => 'building', 'categories' => []],
        ]);

        $data = HomeBatchFinder::build($s);
        $counts = array_column($data['tracks'], 'count', 'name');
        $this->assertSame(['Medicine' => 1, 'Dentistry' => 1, 'BCS' => 0], $counts);
        $this->assertNotContains('Zz Hidden Batch', array_column($data['courses'], 'title'));
        $dental = $data['tracks'][1];
        $this->assertSame([['id' => $cat, 'name' => 'Zz Postgraduate', 'count' => 1]], $dental['levels']);
        $this->assertSame([], $data['tracks'][0]['levels']);   // unnamed category: no chip
    }

    public function test_homepage_draws_the_new_sections_in_order()
    {
        DB::table('home_sections')->update(['is_active' => 0]);
        DB::table('batchpackages')->update(['showing_status' => 0]);
        $batchId = $this->course('Zz Cawson Batch', 424242);
        $this->section('hero_intro', 'Zz Strong basics.', ['title_accent' => 'Zz Confident doctors.', 'btn1_text' => 'Zz See batches', 'btn1_link' => '#batches'],
            [['source' => 'text', 'value' => '2016', 'label' => 'Teaching since'], ['source' => 'batches', 'value' => '', 'label' => 'Zz open now']], -20);
        $this->section('batch_finder', 'Zz Find your next batch', ['button_text' => 'Enroll', 'empty_text' => 'Zz coming soon text'],
            [['name' => 'Dentistry', 'sub' => 'Zz BDS', 'icon' => 'tooth', 'categories' => [424242]], ['name' => 'BCS', 'sub' => '', 'icon' => 'building', 'categories' => []]], -19);
        $this->section('cta_band', 'Zz Start free.', ['text' => 'Zz free text'], [['text' => 'Zz Watch', 'link' => '/student/free_lecture', 'style' => 'primary']], -18);
        $this->section('contact', 'Zz Talk to us', ['map_link' => 'https://www.google.com/maps?q=1,2'], [['label' => 'WhatsApp', 'value' => '+880 1', 'link' => 'https://wa.me/8801']], -17);

        $res = $this->get('/')->assertOk();
        $res->assertSee('Zz Confident doctors.')->assertSee('Zz Cawson Batch')->assertSee('৳3,000')
            ->assertSee(route('batch_content', $batchId))->assertSee('Zz BDS')->assertSee('BCS batches coming soon')
            ->assertSee('id="batches"', false)->assertSee('id="free"', false)->assertSee('https://wa.me/8801');
        $html = $res->getContent();
        $this->assertLessThan(strpos($html, 'Zz Find your next batch'), strpos($html, 'Zz Strong basics.'));
        $this->assertLessThan(strpos($html, 'Zz Talk to us'), strpos($html, 'Zz Start free.'));
        $this->assertStringContainsString('<dd>1</dd><dt>Zz open now</dt>', $html);   // counted, not typed
    }

    public function test_admin_editor_opens_and_saves_every_new_type()
    {
        $this->actingAs($this->admin());
        foreach (['hero_intro', 'batch_finder', 'features', 'cta_band', 'steps', 'contact'] as $type) {
            $s = $this->section($type, 'Zz ' . $type, [], []);
            $this->get('/admin/sections/' . $s->id . '/data-input')->assertOk()->assertSee('section_title', false);
        }

        $s = $this->section('cta_band', 'Zz old heading', [], []);
        $this->post('/admin/sections/' . $s->id . '/data-input', [
            'section_title' => 'Zz New heading',
            's' => ['text' => 'Zz band text'],
            'button_text' => ['Zz Free lecture', '', 'Zz Bad link'],
            'button_link' => ['/student/free_lecture', '', 'javascript:alert(1)'],
            'button_style' => ['primary', 'primary', 'light'],
        ])->assertRedirect();
        $s->refresh();
        $this->assertSame('Zz New heading', $s->title);
        $this->assertSame('Zz band text', $s->setting('text'));
        $this->assertSame([
            ['text' => 'Zz Free lecture', 'link' => '/student/free_lecture', 'style' => 'primary'],
            ['text' => 'Zz Bad link', 'link' => '#', 'style' => 'light'],
        ], $s->items);

        $f = $this->section('batch_finder', 'Zz finder', [], []);
        $this->post('/admin/sections/' . $f->id . '/data-input', [
            'section_title' => 'Zz finder', 's' => ['eyebrow' => 'Zz eyebrow'],
            'track_name' => ['Medicine', 'Dentistry'], 'track_sub' => ['', 'Zz'], 'track_icon' => ['medicine', 'nope'],
            'track_categories' => [0 => ['5'], 1 => ['2', '2', '7']],
        ])->assertRedirect();
        $f->refresh();
        $this->assertSame([5], $f->items[0]['categories']);
        $this->assertSame([2, 7], $f->items[1]['categories']);
        $this->assertSame('star', $f->items[1]['icon']);   // unknown icon falls back
        $this->assertSame(2, $f->item_count);
    }

    public function test_map_embed_accepts_google_maps_only()
    {
        $pb = 'https://www.google.com/maps/embed?pb=!1m18!1m12!3d23.77!2d90.35';
        $this->assertSame($pb, HomeSection::mapEmbedUrl('<iframe src="' . $pb . '" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>'));
        $this->assertSame($pb, HomeSection::mapEmbedUrl($pb));
        $this->assertSame('https://maps.google.com/maps?q=23.776223%2C90.359124&z=16&output=embed',
            HomeSection::mapEmbedUrl('https://www.google.com/maps?q=23.776223,90.359124'));
        foreach (['<iframe src="https://evil.example/maps/embed"></iframe>', 'http://www.google.com/maps/embed?pb=1',
                  'javascript:alert(1)', 'https://www.google.com.evil.example/maps/embed', 'https://www.google.com/search?q=x',
                  '<iframe srcdoc="<script>alert(1)</script>"></iframe>'] as $bad) {
            $this->assertNull(HomeSection::mapEmbedUrl($bad), $bad);
        }
    }

    public function test_contact_section_saves_and_shows_the_embedded_map()
    {
        $this->actingAs($this->admin());
        $s = $this->section('contact', 'Zz Talk to us', ['map_link' => 'https://www.google.com/maps?q=1,2'], []);
        $this->get('/admin/sections/' . $s->id . '/data-input')->assertOk()->assertSee('Embedded map')->assertSee('id="map-frame"', false);

        $pb = 'https://www.google.com/maps/embed?pb=!1m18!zz';
        $post = function ($embed) use ($s) {
            return $this->post('/admin/sections/' . $s->id . '/data-input', [
                'section_title' => 'Zz Talk to us',
                's' => ['map_link' => 'https://www.google.com/maps?q=1,2', 'map_embed' => $embed],
                'row_label' => ['Email'], 'row_value' => ['a@b.c'], 'row_link' => ['mailto:a@b.c'],
            ]);
        };

        $post('<iframe src="' . $pb . '" width="600"></iframe>')->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($pb, $s->refresh()->setting('map_embed'));   // only the address is stored

        $post('<iframe src="https://evil.example/x"></iframe>')->assertSessionHasErrors('s.map_embed');
        $this->assertSame($pb, $s->refresh()->setting('map_embed'));   // refused, nothing changed

        DB::table('home_sections')->where('id', '!=', $s->id)->update(['is_active' => 0]);
        $this->get('/')->assertOk()->assertSee('pbh-map--embed', false)->assertSee('src="' . e($pb) . '"', false)
            ->assertSee('class="pbh-map__open"', false);

        $post('')->assertRedirect();
        $this->assertSame('', $s->refresh()->setting('map_embed'));
        $this->get('/')->assertDontSee('pbh-map--embed', false)->assertSee('Open in Google Maps');
    }

    public function test_category_order_is_saved_shown_in_the_editor_and_used_on_the_homepage()
    {
        DB::table('batchpackages')->update(['showing_status' => 0]);
        $ids = [];
        foreach (['Zz One', 'Zz Two', 'Zz Three'] as $name) {
            $ids[] = $id = DB::table('batch_categories')->insertGetId(['name' => $name, 'slug' => str_slug($name), 'status' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $this->course($name . ' course', $id);
        }
        $order = [$ids[2], $ids[0]];
        $s = $this->section('batch_finder', 'Zz finder', [], []);
        $this->actingAs($this->admin());
        $this->post(route('admin.sections.save-data', $s->id), ['track_name' => ['Zz'], 'track_sub' => [''], 'track_icon' => ['tooth'],
            'track_categories' => [0 => $order]])->assertSessionHasNoErrors();

        $html = $this->get('/admin/sections/' . $s->id . '/data-input')->assertOk()->getContent();
        $first = substr($html, 0, strpos($html, '<template id="tpl-item">'));
        preg_match_all('#track_categories\[__I__\]\[\]" value="(\d+)" checked#', $first, $m);
        $this->assertSame($order, array_map('intval', $m[1]));
        $this->assertGreaterThan(strpos($first, 'Zz One ('), strpos($first, 'Zz Two ('));   // unticked ones come last

        $track = HomeBatchFinder::build(HomeSection::find($s->id))['tracks'][0];
        $this->assertSame($order, array_column($track['levels'], 'id'));
    }
}
