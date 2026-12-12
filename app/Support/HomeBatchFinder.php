<?php

namespace App\Support;

use App\BatchCategory;
use App\Batchpackage;
use App\HomeSection;

/**
 * Data for the homepage "Batch finder": the tracks an admin set up (each a group of course
 * categories) and the website courses (batchpackages with showing_status = 1) in each.
 */
class HomeBatchFinder
{
    /** Website courses, newest first (same order as the course search page). */
    public static function websiteCourses()
    {
        return Batchpackage::where('showing_status', 1)->latest('updated_at')->get();
    }

    /**
     * @return array [
     *   'tracks'  => [['key', 'name', 'sub', 'icon', 'levels' => [['id', 'name', 'count']], 'count']],
     *   'courses' => [['id', 'title', 'desc', 'duration', 'price', 'price_note', 'fee_text', 'category', 'level', 'link', 'tracks' => [keys]]],
     * ]
     */
    public static function build(HomeSection $section)
    {
        $courses = self::websiteCourses();
        $names = BatchCategory::pluck('name', 'id');

        $tracks = [];
        foreach ($section->items as $i => $item) {
            $item = (array) $item;
            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $ids = array_values(array_unique(array_map('intval', (array) ($item['categories'] ?? []))));
            $tracks[] = [
                'key'  => 't' . $i,
                'name' => $name,
                'sub'  => trim((string) ($item['sub'] ?? '')),
                'icon' => $item['icon'] ?? 'star',
                'ids'  => $ids,
            ];
        }

        // No tracks set up yet: one track holding every website course.
        if (empty($tracks)) {
            $tracks[] = [
                'key'  => 'all',
                'name' => 'All courses',
                'sub'  => '',
                'icon' => 'book',
                'ids'  => null,
            ];
        }

        $rows = [];
        foreach ($courses as $course) {
            $categoryId = (int) $course->batch_category;
            $inTracks = [];
            foreach ($tracks as $track) {
                if ($track['ids'] === null || in_array($categoryId, $track['ids'], true)) {
                    $inTracks[] = $track['key'];
                }
            }
            if (empty($inTracks)) {
                continue;
            }
            $fee = self::fee($course->fild_2);
            $rows[] = [
                'id'         => $course->id,
                'title'      => $course->title,
                'desc'       => trim((string) $course->fild_1),
                'duration'   => self::clean($course->fild_3),
                'price'      => $fee['price'],
                'price_note' => $fee['note'],
                'fee_text'   => trim((string) $course->fild_2),
                'category'   => $categoryId,
                'level'      => $names[$categoryId] ?? null,
                'link'       => route('batch_content', $course->batch_id),
                'tracks'     => $inTracks,
            ];
        }

        $out = [];
        foreach ($tracks as $track) {
            $mine = array_values(array_filter($rows, function ($row) use ($track) {
                return in_array($track['key'], $row['tracks'], true);
            }));
            $levels = [];
            foreach ($mine as $row) {
                if ($row['level'] === null) continue; // a category with no name gets no chip
                if (!isset($levels[$row['category']])) {
                    $levels[$row['category']] = ['id' => $row['category'], 'name' => $row['level'], 'count' => 0];
                }
                $levels[$row['category']]['count']++;
            }
            // Chips follow the order the admin picked the categories in.
            if ($track['ids']) {
                $order = array_flip($track['ids']);
                uasort($levels, function ($a, $b) use ($order) {
                    return ($order[$a['id']] ?? 999) <=> ($order[$b['id']] ?? 999);
                });
            }
            $out[] = [
                'key'    => $track['key'],
                'name'   => $track['name'],
                'sub'    => $track['sub'],
                'icon'   => $track['icon'],
                'count'  => count($mine),
                'levels' => array_values($levels),
            ];
        }

        return ['tracks' => $out, 'courses' => $rows];
    }

    /**
     * Turns the free-text fee ("7500 Taka ( Without Lecture Notes ); 12000 Taka ( With Lecture Notes )")
     * into a headline price ("৳7,500") and a short note ("৳12,000 with lecture notes").
     * Nothing is made up: when no number is found the text is shown as written.
     */
    public static function fee($text)
    {
        $text = trim((string) $text);
        if ($text === '' || strtolower($text) === 'null') {
            return ['price' => '', 'note' => ''];
        }
        $parts = array_values(array_filter(array_map('trim', explode(';', $text)), 'strlen'));
        $first = $parts[0] ?? $text;

        // A number counts as the price only when the text names the currency (tk, taka, BDT or ৳).
        if (!preg_match('/(taka|\btk\b|bdt|৳)/iu', $first) || !preg_match('/\d[\d,]*/', $first, $m)) {
            return ['price' => '', 'note' => $text];
        }
        $price = '৳' . number_format((int) str_replace(',', '', $m[0]));
        $rest = self::describe(str_replace($m[0], '', $first));

        if (count($parts) > 1) {
            $notes = [];
            foreach (array_slice($parts, 1) as $part) {
                $notes[] = preg_replace_callback('/\d[\d,]*/', function ($n) {
                    return '৳' . number_format((int) str_replace(',', '', $n[0]));
                }, self::describe($part, true), 1);
            }
            $note = implode(' · ', $notes);
        } else {
            $note = $rest;
        }
        return ['price' => $price, 'note' => $note];
    }

    /** "( Without Lecture Notes )" → "Without lecture notes"; "Taka / 1 year" → "1 year". */
    private static function describe($text, $keepNumber = false)
    {
        $text = preg_replace('/\b(taka|tk\.?|bdt)\b|৳/iu', '', (string) $text);
        $text = trim(preg_replace('/\s+/', ' ', str_replace(['(', ')'], ' ', $text)));
        $text = trim($text, " /-–:");
        if ($text === '') {
            return '';
        }
        if ($keepNumber) {
            // "12000 With Lecture Notes" → "12000 with lecture notes"
            return preg_replace_callback('/\s([A-Z][a-z]+)/', function ($w) {
                return ' ' . strtolower($w[1]);
            }, $text);
        }
        return ucfirst(strtolower($text));
    }

    private static function clean($text)
    {
        $text = trim((string) $text);
        return in_array(strtolower($text), ['', 'null', '/'], true) ? '' : $text;
    }
}
