<?php

use App\Support\FounderProfile;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * About us → Founder: name, role, introduction, qualifications and registration line from the founder's 2026 CV.
 * Only those fields change; the photo, headings, quote switch and CV file stay. The values they replace are kept
 * in the row (founder._before_cv), so down() can put them back. Without a saved row the new defaults apply anyway.
 */
class FounderProfileFromCv extends Migration
{
    public function up()
    {
        $row = $this->row();
        if (!$row) {
            return;
        }
        $content = json_decode((string) $row->content, true) ?: [];
        $founder = isset($content['founder']) && is_array($content['founder']) ? $content['founder'] : [];
        if (!isset($founder['_before_cv'])) {
            $founder['_before_cv'] = array_intersect_key($founder, FounderProfile::fields());
        }
        $content['founder'] = array_merge($founder, FounderProfile::fields());
        DB::table('site_pages')->where('id', $row->id)->update(['content' => json_encode($content, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }

    public function down()
    {
        $row = $this->row();
        if (!$row) {
            return;
        }
        $content = json_decode((string) $row->content, true) ?: [];
        if (!isset($content['founder']['_before_cv'])) {
            return;
        }
        $before = $content['founder']['_before_cv'];
        unset($content['founder']['_before_cv']);
        foreach (array_keys(FounderProfile::fields()) as $k) {
            unset($content['founder'][$k]);
        }
        $content['founder'] = array_merge($content['founder'], $before);
        DB::table('site_pages')->where('id', $row->id)->update(['content' => json_encode($content, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }

    private function row()
    {
        return Schema::hasTable('site_pages') ? DB::table('site_pages')->where('slug', 'about-us')->first() : null;
    }
}
