<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * The floating bottom bar on phones (Admin → Website content → Mobile bar).
 *
 * Stored as one JSON row in business_settings (type 'mobile_nav'): {enabled, items: [...]}. Until an admin
 * saves it, defaults() is used. Each item goes to a destination; most destinations open a different page
 * once a student is logged in (Exams: free exams → the student's exams), and an item can have its own
 * label and icon for logged-in students (Login → Dashboard).
 */
class MobileNav
{
    const SETTING = 'mobile_nav';
    const MAX_VISIBLE = 5;   // per visitor: more than five do not fit a phone's width
    const MAX_ITEMS = 8;

    /** key => [admin label, link for visitors, link for logged-in students ({id} = student id), default icon]. */
    const DESTINATIONS = [
        'home'     => ['Home page',                                   '/',                      '/',                        'home'],
        'courses'  => ['All courses',                                 '/batches',               '/batches',                 'courses'],
        'exams'    => ['Exams (free exams → my exams after login)',   '/student/free_exam',     '/exam/user/{id}',          'exam'],
        'lectures' => ['Lectures (free lectures → my lectures)',      '/student/free_lecture',  '/lecture/user/{id}',       'play'],
        'account'  => ['Login → Dashboard after login',               '/student/login',         '/student/profile/{id}',    'user'],
        'results'  => ['My exam results (login first)',               '/student/login',         '/my_exam_history/{id}',    'results'],
        'notices'  => ['Notices',                                     '/notices',               '/notices',                 'bell'],
        'books'    => ['Books',                                       '/books',                 '/books',                   'books'],
        'contact'  => ['Contact page',                                '/contact',               '/contact',                 'chat'],
        'custom'   => ['Custom link…',                                '',                       '',                         'link'],
    ];

    const AUDIENCES = ['all' => 'Everyone', 'guest' => 'Only before login', 'student' => 'Only after login'];

    /** Icon key => [admin label, SVG inner markup on a 24×24 stroke grid]. */
    const ICONS = [
        'home'      => ['Home',        '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>'],
        'courses'   => ['Courses',     '<path d="M2 5.5A1.5 1.5 0 0 1 3.5 4H9a3 3 0 0 1 3 3v13a2.5 2.5 0 0 0-2.5-2.5h-6A1.5 1.5 0 0 1 2 16z"/><path d="M22 5.5A1.5 1.5 0 0 0 20.5 4H15a3 3 0 0 0-3 3v13a2.5 2.5 0 0 1 2.5-2.5h6a1.5 1.5 0 0 0 1.5-1.5z"/>'],
        'exam'      => ['Exam',        '<rect x="5" y="3.5" width="14" height="18" rx="2"/><path d="M9 3.5h6v3H9z"/><path d="m9 13.5 2 2 4-4.5"/>'],
        'play'      => ['Lecture',     '<rect x="2.5" y="4.5" width="19" height="15" rx="3"/><path d="m10 9 5 3-5 3z"/>'],
        'user'      => ['Person',      '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>'],
        'login'     => ['Log in',      '<path d="M14 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5"/><path d="M15 12H3"/>'],
        'dashboard' => ['Dashboard',   '<rect x="3" y="3" width="7.5" height="9" rx="1.5"/><rect x="13.5" y="3" width="7.5" height="5" rx="1.5"/><rect x="13.5" y="11" width="7.5" height="10" rx="1.5"/><rect x="3" y="15" width="7.5" height="6" rx="1.5"/>'],
        'results'   => ['Results',     '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M21 20H3"/>'],
        'trophy'    => ['Trophy',      '<path d="M8 4h8v5a4 4 0 0 1-8 0z"/><path d="M8 6H5a3 3 0 0 0 3 4"/><path d="M16 6h3a3 3 0 0 1-3 4"/><path d="M12 13v4"/><path d="M8 21h8l-1-4H9z"/>'],
        'bell'      => ['Notices',     '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>'],
        'books'     => ['Books',       '<path d="M5 4h4v16H5z"/><path d="M9 4h4v16H9z"/><path d="m14.5 5 3.8-1 3.2 15.5-3.8 1z"/>'],
        'chat'      => ['Chat',        '<path d="M4 5h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H9l-5 4V6a1 1 0 0 1 1-1z"/>'],
        'search'    => ['Search',      '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>'],
        'calendar'  => ['Calendar',    '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M8 3v4"/><path d="M16 3v4"/>'],
        'live'      => ['Live class',  '<circle cx="12" cy="12" r="2.5"/><path d="M7.8 7.8a6 6 0 0 0 0 8.4"/><path d="M16.2 16.2a6 6 0 0 0 0-8.4"/><path d="M4.9 4.9a10 10 0 0 0 0 14.2"/><path d="M19.1 19.1a10 10 0 0 0 0-14.2"/>'],
        'link'      => ['Link',        '<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/>'],
    ];

    public static function defaults()
    {
        return [
            'enabled' => true,
            'items' => [
                self::item(['label' => 'Home', 'dest' => 'home', 'icon' => 'home']),
                self::item(['label' => 'Courses', 'dest' => 'courses', 'icon' => 'courses']),
                self::item(['label' => 'Exams', 'dest' => 'exams', 'icon' => 'exam']),
                self::item(['label' => 'Lectures', 'dest' => 'lectures', 'icon' => 'play']),
                self::item(['label' => 'Login', 'label_in' => 'Dashboard', 'dest' => 'account', 'icon' => 'user', 'icon_in' => 'dashboard']),
            ],
        ];
    }

    /** One item with every field present and valid. */
    public static function item(array $raw)
    {
        $dest = array_key_exists($raw['dest'] ?? '', self::DESTINATIONS) ? $raw['dest'] : 'custom';
        $icon = array_key_exists($raw['icon'] ?? '', self::ICONS) ? $raw['icon'] : self::DESTINATIONS[$dest][3];
        return [
            'label'    => mb_substr(trim((string) ($raw['label'] ?? '')), 0, 16),
            'label_in' => mb_substr(trim((string) ($raw['label_in'] ?? '')), 0, 16),
            'icon'     => $icon,
            'icon_in'  => array_key_exists($raw['icon_in'] ?? '', self::ICONS) ? $raw['icon_in'] : '',
            'dest'     => $dest,
            'url'      => $dest === 'custom' ? self::safeLink($raw['url'] ?? '') : '',
            'show'     => array_key_exists($raw['show'] ?? '', self::AUDIENCES) ? $raw['show'] : 'all',
            'active'   => !array_key_exists('active', $raw) || (bool) $raw['active'],
        ];
    }

    public static function config()
    {
        $json = DB::table('business_settings')->where('type', self::SETTING)->value('value');
        $data = $json ? json_decode($json, true) : null;
        if (!is_array($data) || !isset($data['items']) || !is_array($data['items'])) {
            return self::defaults();
        }
        return ['enabled' => (bool) ($data['enabled'] ?? true), 'items' => array_map([self::class, 'item'], array_values($data['items']))];
    }

    public static function save($enabled, array $items)
    {
        $value = json_encode(['enabled' => (bool) $enabled, 'items' => array_values(array_map([self::class, 'item'], $items))]);
        $row = DB::table('business_settings')->where('type', self::SETTING)->first();
        if ($row) {
            DB::table('business_settings')->where('id', $row->id)->update(['value' => $value, 'updated_at' => now()]);
        } else {
            DB::table('business_settings')->insert(['type' => self::SETTING, 'value' => $value, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /** Items one kind of visitor sees ($studentId null = not logged in), at most MAX_VISIBLE. */
    public static function visibleFor(array $items, $studentId)
    {
        $in = (bool) $studentId;
        return array_values(array_slice(array_filter($items, function ($it) use ($in) {
            if (!$it['active'] || $it['label'] === '') return false;
            if ($it['dest'] === 'custom' && $it['url'] === '') return false;
            return $it['show'] === 'all' || $it['show'] === ($in ? 'student' : 'guest');
        }), 0, self::MAX_VISIBLE));
    }

    /**
     * What the bar shows for this request: [] when switched off or empty.
     * Each: label, icon (SVG markup), href, current (this page), external.
     */
    public static function forRequest($request, $studentId)
    {
        $config = self::config();
        if (!$config['enabled']) return [];

        $path = '/' . trim($request->path(), '/');
        $links = [];
        foreach (self::visibleFor($config['items'], $studentId) as $it) {
            $links[] = self::resolve($it, $studentId);
        }
        // the one whose path matches this page best is the current one
        $best = -1; $bestLen = -1;
        $base = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
        foreach ($links as $i => $l) {
            if ($l['external'] || !preg_match('#^(https?://|/)#i', $l['href'])) continue;   // mailto:, #anchors…
            $p = parse_url($l['href'], PHP_URL_PATH);
            if ($p === false) continue;
            $p = (string) $p;   // url('/') has no path
            if ($base !== '' && strpos($p, $base) === 0) $p = substr($p, strlen($base));   // site in a subfolder
            $p = '/' . trim($p, '/');
            $hit = $p === '/' ? $path === '/' : ($path === $p || strpos($path, $p . '/') === 0);
            if ($hit && strlen($p) > $bestLen) { $best = $i; $bestLen = strlen($p); }
        }
        if ($best >= 0) $links[$best]['current'] = true;
        return $links;
    }

    public static function resolve(array $it, $studentId)
    {
        $in = (bool) $studentId;
        if ($it['dest'] === 'custom') {
            $href = $it['url'];
        } else {
            $href = str_replace('{id}', (int) $studentId, self::DESTINATIONS[$it['dest']][$in ? 2 : 1]);
        }
        $icon = ($in && $it['icon_in']) ? $it['icon_in'] : $it['icon'];
        $external = (bool) preg_match('#^https?://#i', $href) && stripos($href, url('/')) !== 0;
        return [
            'label'    => ($in && $it['label_in'] !== '') ? $it['label_in'] : $it['label'],
            'icon'     => self::ICONS[$icon][1],
            'href'     => (strpos($href, '/') === 0) ? url($href) : $href,
            'current'  => false,
            'external' => $external,
        ];
    }

    /** Links safe to put in an href: http(s), mailto, tel, site paths and #anchors. */
    public static function safeLink($link)
    {
        $link = trim((string) $link);
        if ($link === '') return '';
        if (preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $link)) return mb_substr($link, 0, 500);
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $link)) return '';
        return mb_substr('https://' . $link, 0, 500);
    }
}
