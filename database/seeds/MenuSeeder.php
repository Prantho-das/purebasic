<?php

use App\Batchpackage;
use App\Menu;
use Illuminate\Database\Seeder;

/**
 * Default website menus: header navigation, header right-side links and two footer columns.
 *
 * Safe to run more than once: items are matched by slug and updated, never duplicated.
 * Links are relative paths so they work on any domain.
 *
 *   php artisan db:seed --class=MenuSeeder
 */
class MenuSeeder extends Seeder
{
    public function run()
    {
        // ---- Header (left): main navigation ----
        $this->item('header', 'home',     'Home',     '/',         1);
        $courses = $this->item('header', 'courses', 'Courses', '/batches', 2);
        $this->item('header', 'books',    'Books',    '/books',    3);
        $this->item('header', 'notices',  'Notices',  '/notices',  4);
        $this->item('header', 'about-us', 'About us', '/about_us', 5);
        $this->item('header', 'contact',  'Contact',  '/contact',  6);

        // Courses dropdown: all courses, then the most recently updated courses shown on the site
        $this->item('header', 'all-courses', 'All courses', '/batches', 1, $courses);
        $position = 2;
        Batchpackage::where('showing_status', 1)->latest('updated_at')->take(5)->get(['batch_id', 'title'])
            ->each(function ($package) use ($courses, &$position) {
                $this->item('header', 'course-' . $package->batch_id, trim($package->title), '/batch_details/' . $package->batch_id, $position++, $courses);
            });

        // Header (right, "other") is left empty: the header already has Register and Log In buttons.

        // ---- Footer: each top-level item is a column heading, its children are the links ----
        $quick = $this->item('footer', 'footer-quick-links', 'Quick links', '#', 1);
        $this->item('footer', 'footer-home',        'Home',        '/',         1, $quick);
        $this->item('footer', 'footer-all-courses', 'All courses', '/batches',  2, $quick);
        $this->item('footer', 'footer-books',       'Books',       '/books',    3, $quick);
        $this->item('footer', 'footer-about-us',    'About us',    '/about_us', 4, $quick);
        $this->item('footer', 'footer-contact',     'Contact',     '/contact',  5, $quick);

        $support = $this->item('footer', 'footer-support', 'Support', '#', 2);
        $this->item('footer', 'footer-notices',        'Notices',                '/notices',             1, $support);
        $this->item('footer', 'footer-news',           'News',                   '/news',                2, $support);
        $this->item('footer', 'footer-help',           'Help',                   '/help',                3, $support);
        $this->item('footer', 'footer-demo-register',  'Free demo registration', '/demo/register',       4, $support);
        $this->item('footer', 'footer-privacy-policy', 'Privacy policy',         '/privacy-policy.html', 5, $support);
    }

    /** Create or update one menu item, matched by its slug. */
    private function item($type, $slug, $name, $url, $position, Menu $parent = null)
    {
        return Menu::updateOrCreate(['slug' => $slug], [
            'name'              => $name,
            'menu_type'         => $type,
            'parent_id'         => $parent ? $parent->id : null,
            'sort_order'        => $position,
            'link_type'         => 'custom',
            'custom_url'        => $url,
            'model_name'        => null,
            'route_name'        => null,
            'batch_id'          => null,
            'class_id'          => null,
            'book_id'           => null,
            'batch_category_id' => null,
            'is_active'         => true,
        ]);
    }
}
