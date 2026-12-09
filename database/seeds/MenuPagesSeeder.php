<?php

use App\Menu;
use Illuminate\Database\Seeder;

/**
 * Adds website pages that were missing from the menus:
 *   Header: "About us" becomes a dropdown with "Our mentors"; a new "Free learning" dropdown
 *           (Free lectures, Free exams, Help & tutorials) goes before "Notices".
 *   Footer: "Our mentors", "Free lectures" and "Free exams" under Quick links.
 * Safe to run again: items are matched by slug and only missing ones are added.
 * Everything can be changed afterwards in Admin → CMS → Menu.
 *
 *   php artisan db:seed --class=MenuPagesSeeder --force
 */
class MenuPagesSeeder extends Seeder
{
    public function run()
    {
        // Header: About us → dropdown. Its first child repeats the page, because on phones
        // tapping a dropdown parent opens the dropdown instead of the page.
        if ($about = Menu::where('slug', 'about-us')->where('menu_type', 'header')->first()) {
            $this->item('header', $about->id, 1, 'about-us-page', 'About Pure Basic', '/about_us');
            $this->item('header', $about->id, 2, 'our-mentors', 'Our mentors', '/mentors');
        }

        // Header: Free learning dropdown, placed before Notices
        if (!Menu::where('slug', 'free-learning')->exists()) {
            $notices = Menu::where('slug', 'notices')->where('menu_type', 'header')->whereNull('parent_id')->first();
            $position = $notices ? (int) $notices->sort_order : (int) Menu::ofType('header')->root()->max('sort_order') + 1;
            // make room: every top-level header item from that position moves one place down
            Menu::ofType('header')->root()->where('sort_order', '>=', $position)->increment('sort_order');
            $this->item('header', null, $position, 'free-learning', 'Free learning', '/student/free_lecture');
        }
        $free = Menu::where('slug', 'free-learning')->first();
        $this->item('header', $free->id, 1, 'free-learning-lectures', 'Free lectures', '/student/free_lecture');
        $this->item('header', $free->id, 2, 'free-learning-exams', 'Free exams', '/student/free_exam');
        $this->item('header', $free->id, 3, 'free-learning-help', 'Help & tutorials', '/help');

        // Footer: Quick links
        if ($quick = Menu::where('slug', 'footer-quick-links')->first()) {
            $next = (int) Menu::where('parent_id', $quick->id)->max('sort_order');
            foreach ([
                ['footer-mentors', 'Our mentors', '/mentors'],
                ['footer-free-lectures', 'Free lectures', '/student/free_lecture'],
                ['footer-free-exams', 'Free exams', '/student/free_exam'],
            ] as [$slug, $name, $url]) {
                if (!Menu::where('slug', $slug)->exists()) {
                    $this->item('footer', $quick->id, ++$next, $slug, $name, $url);
                }
            }
        }
    }

    /** Adds a custom-link menu item unless one with this slug already exists. */
    private function item($type, $parentId, $order, $slug, $name, $url)
    {
        return Menu::firstOrCreate(['slug' => $slug], [
            'name'       => $name,
            'menu_type'  => $type,
            'parent_id'  => $parentId,
            'sort_order' => $order,
            'link_type'  => 'custom',
            'custom_url' => $url,
            'is_active'  => true,
        ]);
    }
}
