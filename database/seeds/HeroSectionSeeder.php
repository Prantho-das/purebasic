<?php

use App\Batchpackage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fills the homepage hero (home_sections.section_type = hero_slider) with real copy and courses.
 * Safe to run again: it updates the existing hero row (or creates one) and skips courses that no longer exist.
 *
 *   php artisan db:seed --class=HeroSectionSeeder --force
 */
class HeroSectionSeeder extends Seeder
{
    public function run()
    {
        $slides = [
            [
                'promotion_title' => 'Admission open',
                'title'           => 'Online post-graduation batches for dental students',
                'enroll_text'     => 'See all courses',
                'enroll_link'     => '/batches',
                // membership ids (batchpackages.batch_id), used by /batch_details/{id}
                'courses'         => [99, 64, 65, 66],
            ],
            [
                'promotion_title' => 'Workshops',
                'title'           => 'Hands-on workshops to sharpen your clinical practice',
                'enroll_text'     => 'See all workshops',
                'enroll_link'     => '/batches',
                'courses'         => [79, 80, 85, 90],
            ],
        ];

        $data = [];
        foreach ($slides as $slide) {
            $items = [];
            foreach ($slide['courses'] as $membershipId) {
                $package = Batchpackage::where('batch_id', $membershipId)->first();
                if (!$package) continue;
                $items[] = [
                    'type'        => 'course',
                    'course_id'   => $membershipId,
                    'course_name' => $package->title,
                    'course_link' => '/batch_details/' . $membershipId,
                ];
            }
            unset($slide['courses']);
            $slide['items'] = $items;
            $data[] = $slide;
        }

        $values = [
            'title'        => 'Your Online Platform for Dental Post-Graduation',
            'subtitle'     => 'Live batches, model tests and expert-led clinical workshops for FCPS, MS/MD and other dental exams. Learn from anywhere, at your own pace.',
            'primary_link' => '/batches',
            'dynamic_data' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'is_active'    => 1,
            'updated_at'   => now(),
        ];

        $existing = DB::table('home_sections')->where('section_type', 'hero_slider')->orderBy('id')->first();
        if ($existing) {
            DB::table('home_sections')->where('id', $existing->id)->update($values);
        } else {
            DB::table('home_sections')->insert($values + ['section_type' => 'hero_slider', 'order_num' => 1, 'created_at' => now()]);
        }
    }
}
