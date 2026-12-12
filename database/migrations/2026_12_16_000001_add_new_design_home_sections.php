<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the sections of the new homepage design (hero, batch finder, features, call-to-action band,
 * steps, contact) with the design's text, above the existing sections. Nothing is deleted or hidden:
 * existing sections only move down (order + 20), and the first Mentors section moves between the
 * call-to-action band and the steps, where the design shows mentors.
 * Runs once: it does nothing when a "hero_intro" section already exists.
 */
class AddNewDesignHomeSections extends Migration
{
    const SHIFT = 20;

    public function up()
    {
        if (!DB::getSchemaBuilder()->hasTable('home_sections')) {
            return;
        }
        if (DB::table('home_sections')->where('section_type', 'hero_intro')->exists()) {
            return;
        }

        $now = now();
        $email = DB::table('business_settings')->where('type', 'site_email')->value('value');
        // On the live site (Dec 2026) category 2 holds the dental courses and category 1 the medical one
        // (Davidson, FCPS part-1 Medicine). Any other category in use is left for the admin to place.
        $used = DB::table('batchpackages')->where('batch_category', '>', 0)->distinct()->pluck('batch_category')->map('intval')->all();
        $dentalCategories = array_values(array_intersect([2], $used));
        $medicalCategories = array_values(array_intersect([1], $used));

        $contactRows = [
            ['label' => 'Office', 'value' => 'RH Home Center, 1st floor, Room 108–109, beside Asia Pacific University, opposite Green Super Market, Green Road, Dhaka 1215', 'link' => ''],
            ['label' => 'WhatsApp', 'value' => '+880 1638-885050', 'link' => 'https://wa.me/8801638885050'],
            ['label' => 'WhatsApp (second number)', 'value' => '+880 1673-652555', 'link' => 'https://wa.me/8801673652555'],
        ];
        if ($email) {
            $contactRows[] = ['label' => 'Email', 'value' => $email, 'link' => 'mailto:' . $email];
        }

        $sections = [
            1 => ['hero_intro', 'Strong basics.', [
                'settings' => [
                    'badge' => 'Teaching doctors since 2016',
                    'title_accent' => 'Confident doctors.',
                    'text' => 'Online batches, live classes and exams for dental and medical students, postgraduate candidates and BCS aspirants, taught by practising specialists from Dhaka Dental College and BSMMU.',
                    'btn1_text' => 'See ongoing batches', 'btn1_link' => '#batches',
                    'btn2_text' => 'Try a free lecture', 'btn2_link' => '#free',
                    'picker_title' => 'What are you preparing for?',
                    'picker_text' => 'Pick your track to see the right batches.',
                ],
                'items' => [
                    ['source' => 'text', 'value' => '2016', 'label' => 'Teaching since'],
                    ['source' => 'batches', 'value' => '', 'label' => 'Batches open now'],
                    ['source' => 'students', 'value' => '', 'label' => 'Registered students'],
                ],
            ]],
            2 => ['batch_finder', 'Find your next batch', [
                'settings' => [
                    'eyebrow' => 'Ongoing batches', 'button_text' => 'Enroll',
                    'empty_text' => 'Message us on WhatsApp to hear first when enrolment opens.',
                    'empty_button' => 'Ask on WhatsApp', 'empty_link' => 'https://wa.me/8801638885050',
                ],
                'items' => [
                    ['name' => 'Medicine', 'sub' => 'MBBS and postgraduate exam prep', 'icon' => 'medicine', 'categories' => $medicalCategories],
                    ['name' => 'Dentistry', 'sub' => 'BDS, FCPS, MS and clinical workshops', 'icon' => 'tooth', 'categories' => $dentalCategories],
                    ['name' => 'BCS', 'sub' => 'Bangladesh Civil Service preparation', 'icon' => 'building', 'categories' => []],
                ],
            ]],
            3 => ['features', 'Everything you need to study, practise and track progress', [
                'settings' => ['eyebrow' => 'One student app'],
                'items' => [
                    ['icon' => 'live', 'name' => 'Live classes', 'desc' => 'Join scheduled classes and ask mentors questions in real time.'],
                    ['icon' => 'play', 'name' => 'Recorded lectures', 'desc' => 'Rewatch any lecture from your batch, anytime.'],
                    ['icon' => 'exam', 'name' => 'Exams and results', 'desc' => 'Sit timed exams and see your result and merit position.'],
                    ['icon' => 'case', 'name' => 'Clinical cases', 'desc' => 'Work through real cases the way you will see them in practice.'],
                    ['icon' => 'bookmark', 'name' => 'Quiz and bookmarks', 'desc' => 'Quick quizzes, and save the questions you want to revise.'],
                    ['icon' => 'chat', 'name' => 'Discussion group', 'desc' => 'Study with your batchmates and mentors in one place.'],
                    ['icon' => 'bell', 'name' => 'Notice board', 'desc' => 'Class schedules, exam dates and news, always up to date.'],
                    ['icon' => 'card', 'name' => 'Payment history', 'desc' => 'Every payment and receipt saved in your account.'],
                ],
            ]],
            4 => ['cta_band', 'Not sure yet? Start free.', [
                'settings' => ['text' => 'Watch a free lecture and sit a free exam to see how our mentors teach and how our results work. No payment needed, just a student account.'],
                'items' => [
                    ['text' => 'Watch a free lecture', 'link' => '/student/free_lecture', 'style' => 'primary'],
                    ['text' => 'Take a free exam', 'link' => '/student/free_exam', 'style' => 'light'],
                ],
            ]],
            6 => ['steps', 'Join in three steps', [
                'settings' => ['eyebrow' => ''],
                'items' => [
                    ['title' => 'Pick a batch', 'text' => 'Choose your track and the batch that fits your exam.'],
                    ['title' => 'Pay online', 'text' => 'Pay from your student account. Your receipt stays in Payment History.'],
                    ['title' => 'Log in and start', 'text' => 'Watch lectures, join live classes and sit exams from phone or laptop.'],
                ],
            ]],
            7 => ['contact', 'Questions? Talk to us.', [
                'settings' => [
                    'eyebrow' => 'Contact', 'map_link' => 'https://www.google.com/maps?q=23.776223,90.359124',
                    'map_title' => 'Open in Google Maps', 'map_note' => 'Green Road, Dhaka',
                ],
                'items' => $contactRows,
            ]],
        ];

        DB::transaction(function () use ($sections, $now) {
            DB::table('home_sections')->update(['order_num' => DB::raw('order_num + ' . self::SHIFT)]);

            $mentor = DB::table('home_sections')->where('section_type', 'mentor')->orderBy('order_num')->orderBy('id')->first();
            if ($mentor) {
                DB::table('home_sections')->where('id', $mentor->id)->update(['order_num' => 5]);
            }

            foreach ($sections as $order => list($type, $title, $data)) {
                DB::table('home_sections')->insert([
                    'title' => $title,
                    'subtitle' => null,
                    'section_type' => $type,
                    'dynamic_data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                    'order_num' => $order,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    public function down()
    {
        // Only undoes this migration's own changes, and only while no new-design section was added later.
        $types = ['hero_intro', 'batch_finder', 'features', 'cta_band', 'steps', 'contact'];
        if (DB::table('home_sections')->whereIn('section_type', $types)->count() !== 6) {
            return;
        }
        DB::transaction(function () use ($types) {
            DB::table('home_sections')->whereIn('section_type', $types)->delete();
            $mentor = DB::table('home_sections')->where('section_type', 'mentor')->where('order_num', 5)->first();
            DB::table('home_sections')->where('order_num', '>', self::SHIFT)->update(['order_num' => DB::raw('order_num - ' . self::SHIFT)]);
            if ($mentor) {
                // Back to the first free position before the old sections' original numbers.
                DB::table('home_sections')->where('id', $mentor->id)->update(['order_num' => 4]);
            }
        });
    }
}
