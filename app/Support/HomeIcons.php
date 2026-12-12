<?php

namespace App\Support;

/**
 * Line icons the homepage sections can use (24×24 SVG paths, drawn with a 2px stroke).
 * Admins pick one by its key; an unknown key falls back to "star".
 */
class HomeIcons
{
    const ICONS = [
        'medicine'  => ['label' => 'Medicine (cross)',   'path' => 'M12 4v16M4 12h16'],
        'tooth'     => ['label' => 'Dentistry (tooth)',  'path' => 'M7 3c-2 0-3 2-3 4 0 4 2 6 2 10 0 2 1 4 2 4s1.5-3 2-5c.5-2 3-2 4 0 .5 2 1 5 2 5s2-2 2-4c0-4 2-6 2-10 0-2-1-4-3-4-2 0-3 1-5 1S9 3 7 3z'],
        'building'  => ['label' => 'Government (BCS)',   'path' => 'M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6'],
        'live'      => ['label' => 'Live class (camera)', 'path' => 'M23 7l-7 5 7 5V7zM1 5h15v14H1z'],
        'play'      => ['label' => 'Recorded lecture',   'path' => 'M5 3l14 9-14 9V3z'],
        'exam'      => ['label' => 'Exam (check box)',   'path' => 'M9 11l3 3 8-8M20 12v7a2 2 0 01-2 2H6a2 2 0 01-2-2V5a2 2 0 012-2h9'],
        'case'      => ['label' => 'Clinical case',      'path' => 'M4 4h16v16H4zM9 9h6M12 6v6M8 16h8'],
        'bookmark'  => ['label' => 'Bookmark',           'path' => 'M19 21l-7-5-7 5V5a2 2 0 012-2h10a2 2 0 012 2z'],
        'chat'      => ['label' => 'Discussion',         'path' => 'M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z'],
        'bell'      => ['label' => 'Notice (bell)',      'path' => 'M18 8a6 6 0 00-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0'],
        'card'      => ['label' => 'Payment (card)',     'path' => 'M2 5h20v14H2zM2 10h20'],
        'book'      => ['label' => 'Book',               'path' => 'M4 19.5A2.5 2.5 0 016.5 17H20V3H6.5A2.5 2.5 0 004 5.5v14zM20 17v4H6.5A2.5 2.5 0 014 18.5'],
        'users'     => ['label' => 'People',             'path' => 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM23 21v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8'],
        'clock'     => ['label' => 'Clock',              'path' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 2'],
        'phone'     => ['label' => 'Phone',              'path' => 'M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2'],
        'chart'     => ['label' => 'Progress (chart)',   'path' => 'M3 3v18h18M7 15l4-4 3 3 6-6'],
        'award'     => ['label' => 'Award',              'path' => 'M12 15a6 6 0 100-12 6 6 0 000 12zM8.2 13.9L7 23l5-3 5 3-1.2-9.1'],
        'star'      => ['label' => 'Star',               'path' => 'M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z'],
    ];

    public static function path($key)
    {
        return (self::ICONS[$key] ?? self::ICONS['star'])['path'];
    }

    /** Inline SVG for an icon key. */
    public static function svg($key, $size = 20)
    {
        return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
            . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="'
            . e(self::path($key)) . '"></path></svg>';
    }

    /** key => label, for admin dropdowns. */
    public static function options()
    {
        $out = [];
        foreach (self::ICONS as $key => $icon) {
            $out[$key] = $icon['label'];
        }
        return $out;
    }
}
