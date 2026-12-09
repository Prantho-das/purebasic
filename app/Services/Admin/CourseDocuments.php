<?php

namespace App\Services\Admin;

use App\Support\RichText;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Class schedules and course-content documents (tables course_documents, course_document_items).
 *
 * A document is published as a page (/class-schedule/{slug}, /course-content/{slug}). Course
 * cards link to it through the link fields they already have: fild_5 (schedule) and fild_4
 * (content), which the website and the student dashboard already follow.
 */
class CourseDocuments
{
    const KINDS = [
        'schedule' => [
            'label' => 'Class schedule', 'plural' => 'Class schedules', 'item' => 'Week', 'items' => 'Weeks',
            'admin' => 'admin/schedules', 'public' => 'class-schedule', 'card_field' => 'fild_5', 'card_label' => 'schedule link',
            'icon' => 'fa-calendar-alt', 'perm' => 'schedules',
        ],
        'content' => [
            'label' => 'Course content', 'plural' => 'Course content', 'item' => 'Section', 'items' => 'Sections',
            'admin' => 'admin/course-content', 'public' => 'course-content', 'card_field' => 'fild_4', 'card_label' => 'content link',
            'icon' => 'fa-folder-open', 'perm' => 'course_content',
        ],
    ];

    const MAX_ITEMS = 120;

    public static function kind($kind)
    {
        abort_unless(isset(self::KINDS[$kind]), 404);
        return self::KINDS[$kind] + ['key' => $kind];
    }

    public static function publicUrl($doc)
    {
        return url(self::KINDS[$doc->kind]['public'] . '/' . $doc->slug);
    }

    public static function adminUrl($kind, $suffix = '')
    {
        return url(self::KINDS[$kind]['admin'] . ($suffix !== '' ? '/' . ltrim($suffix, '/') : ''));
    }

    // ----- Google Drive -----------------------------------------------------------------------

    /** 'file', 'folder', 'doc' (Docs/Sheets/Slides) or null when the link isn't Google Drive. */
    public static function driveType($url)
    {
        $url = (string) $url;
        if (preg_match('#^https://drive\.google\.com/drive/(u/\d+/)?folders/[\w-]+#', $url)) {
            return 'folder';
        }
        if (preg_match('#^https://(drive|docs)\.google\.com/(file|document|spreadsheets|presentation)/d/[\w-]+#', $url, $m)) {
            return $m[2] === 'file' ? 'file' : 'doc';
        }
        if (preg_match('#^https://drive\.google\.com/open\?id=[\w-]+#', $url)) {
            return 'file';
        }
        return null;
    }

    /** A URL that can be shown in an iframe, or null. Works for files shared "Anyone with the link". */
    public static function driveEmbed($url)
    {
        $url = (string) $url;
        if (preg_match('#^https://drive\.google\.com/drive/(?:u/\d+/)?folders/([\w-]+)#', $url, $m)) {
            return 'https://drive.google.com/embeddedfolderview?id=' . $m[1] . '#list';
        }
        if (preg_match('#^https://(drive|docs)\.google\.com/(file|document|spreadsheets|presentation)/d/([\w-]+)#', $url, $m)) {
            return 'https://' . $m[1] . '.google.com/' . $m[2] . '/d/' . $m[3] . '/preview';
        }
        if (preg_match('#^https://drive\.google\.com/open\?id=([\w-]+)#', $url, $m)) {
            return 'https://drive.google.com/file/d/' . $m[1] . '/preview';
        }
        return null;
    }

    public static function linkLabel($url, $label = null)
    {
        if ($label) {
            return $label;
        }
        $type = self::driveType($url);
        return $type === 'folder' ? 'Open the Google Drive folder' : ($type ? 'Open in Google Drive' : 'Open link');
    }

    // ----- items --------------------------------------------------------------------------------

    /**
     * Rows from the form (items[k][field]) → clean rows for course_document_items, plus errors.
     * Returns [rows, errors]; errors are keyed "items.N" (N counted from 1).
     */
    public static function itemsFromInput($kind, $input)
    {
        $rows = [];
        $errors = [];
        $n = 0;
        foreach (array_values(is_array($input) ? $input : []) as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $n++;
            $label = self::KINDS[$kind]['item'] . ' ' . $n;
            $row = [
                'title' => mb_substr(trim((string) ($raw['title'] ?? '')), 0, 200),
                'starts_on' => null, 'ends_on' => null, 'live_on' => null, 'exam_on' => null,
                'topics' => self::topics($raw['topics'] ?? ''),
                'videos' => null, 'minutes' => null,
                'body' => RichText::clean($raw['body'] ?? ''),
                'link_url' => trim((string) ($raw['link_url'] ?? '')) ?: null,
                'link_label' => mb_substr(trim((string) ($raw['link_label'] ?? '')), 0, 120) ?: null,
            ];
            $blank = $row['title'] === '' && !$row['topics'] && !$row['body'] && !$row['link_url']
                && trim(implode('', array_map('strval', array_intersect_key($raw, array_flip(['starts_on', 'ends_on', 'live_on', 'exam_on', 'videos', 'minutes']))))) === '';
            if ($blank) {
                $n--;
                continue;   // an empty row the admin added and never filled in
            }
            if ($row['title'] === '') {
                $row['title'] = $label;
            }
            if ($kind === 'schedule') {
                foreach (['starts_on', 'ends_on', 'live_on', 'exam_on'] as $f) {
                    $v = trim((string) ($raw[$f] ?? ''));
                    if ($v === '') {
                        continue;
                    }
                    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) || !strtotime($v)) {
                        $errors["items.$n"] = "$label: a date isn’t valid.";
                        continue;
                    }
                    $row[$f] = $v;
                }
                if ($row['starts_on'] && $row['ends_on'] && $row['ends_on'] < $row['starts_on']) {
                    $errors["items.$n"] = "$label ends before it starts.";
                }
                foreach (['videos', 'minutes'] as $f) {
                    $v = trim((string) ($raw[$f] ?? ''));
                    if ($v === '') {
                        continue;
                    }
                    if (!ctype_digit($v) || (int) $v > 100000) {
                        $errors["items.$n"] = "$label: " . ($f === 'videos' ? 'recorded videos' : 'minutes') . ' must be a whole number.';
                        continue;
                    }
                    $row[$f] = (int) $v;
                }
            }
            if ($row['link_url'] && (!preg_match('#^https?://#i', $row['link_url']) || !filter_var($row['link_url'], FILTER_VALIDATE_URL) || strlen($row['link_url']) > 500)) {
                $errors["items.$n"] = "$label: the link must be a full web address (https://…).";
            }
            $rows[] = $row;
        }
        if (count($rows) > self::MAX_ITEMS) {
            $errors['items'] = 'At most ' . self::MAX_ITEMS . ' ' . strtolower(self::KINDS[$kind]['items']) . '.';
        }
        return [$rows, $errors];
    }

    public static function topics($text)
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) $text);
        $out = [];
        foreach ($lines as $l) {
            $l = trim(preg_replace('/^\s*([-*•·]|\d+[.)])\s+/u', '', $l));
            if ($l !== '') {
                $out[] = mb_substr($l, 0, 200);
            }
            if (count($out) >= 100) {
                break;
            }
        }
        return $out ? implode("\n", $out) : null;
    }

    public static function saveItems($documentId, array $rows)
    {
        DB::table('course_document_items')->where('document_id', $documentId)->delete();
        $now = now();
        foreach (array_values($rows) as $i => $row) {
            DB::table('course_document_items')->insert($row + ['document_id' => $documentId, 'position' => $i + 1, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public static function items($documentId)
    {
        return DB::table('course_document_items')->where('document_id', $documentId)->orderBy('position')->orderBy('id')->get();
    }

    /** Short form of a document for the activity log. */
    public static function snapshot($doc, $items)
    {
        $list = [];
        foreach ($items as $it) {
            $it = (object) $it;
            $list[] = trim($it->title . (!empty($it->starts_on) ? ' ' . $it->starts_on . '–' . ($it->ends_on ?? '') : '')
                . (!empty($it->topics) ? ': ' . str_replace("\n", ', ', Str::limit($it->topics, 160)) : '')
                . (!empty($it->body) ? ' (note: ' . RichText::plain($it->body, 120) . ')' : '')
                . (!empty($it->link_url) ? ' [' . $it->link_url . ']' : ''));
        }
        return [
            'title' => $doc->title, 'heading' => $doc->heading, 'status' => (int) $doc->status ? 'published' : 'draft',
            'drive_url' => $doc->drive_url, 'intro' => RichText::plain($doc->intro, 300), 'items' => $list,
        ];
    }

    /** Move every date by $days. */
    public static function shiftRows(array $rows, $days)
    {
        if (!$days) {
            return $rows;
        }
        foreach ($rows as &$r) {
            foreach (['starts_on', 'ends_on', 'live_on', 'exam_on'] as $f) {
                if (!empty($r[$f])) {
                    $r[$f] = Carbon::parse($r[$f])->addDays($days)->toDateString();
                }
            }
        }
        return $rows;
    }

    public static function uniqueSlug($title, $ignoreId = null)
    {
        $base = Str::slug($title) ?: 'document';
        $base = substr($base, 0, 140);
        $slug = $base;
        $i = 2;
        while (DB::table('course_documents')->where('slug', $slug)->when($ignoreId, function ($q) use ($ignoreId) {
            $q->where('id', '!=', $ignoreId);
        })->exists()) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    // ----- course cards -----------------------------------------------------------------------

    /** Course cards (batchpackages) whose link field points at this document's page. */
    public static function cardsUsing($doc)
    {
        $field = self::KINDS[$doc->kind]['card_field'];
        $path = '/' . self::KINDS[$doc->kind]['public'] . '/' . $doc->slug;
        return DB::table('batchpackages')
            ->where(function ($q) use ($field, $path) {
                $q->where($field, 'like', '%' . $path)->orWhere($field, 'like', '%' . $path . '?%');
            })
            ->orderBy('id', 'desc')
            ->get(['id', 'batch_id', 'title', 'status', $field . ' as link']);
    }

    // ----- import -----------------------------------------------------------------------------

    /**
     * Weeks from an old schedule page in the "week-card" format (purebasic.com.bd/pgbatch_schedule.html):
     * <h2>Week 1 (23 Apr – 29 Apr)</h2>, "Live Class: 23 Apr | Exam: 29 Apr", <li> topics and
     * "Recorded Videos: 36 | Duration: >730 min". The page has no years: $year is the year of the
     * first week, and a date that jumps back more than half a year moves to the next year.
     */
    public static function importScheduleHtml($html, $year)
    {
        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?>' . $html, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xp = new \DOMXPath($doc);

        $heading = null;
        foreach (['//header//h1', '//header//h2', '//header//h3', '//h1'] as $q) {
            $node = $xp->query($q)->item(0);
            if ($node && trim($node->textContent) !== '') {
                $heading = trim(preg_replace('/\s+/', ' ', $node->textContent));
                break;
            }
        }

        $cards = $xp->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' week-card ')]");
        $rows = [];
        $last = null;
        $year = (int) $year;
        $mon = '(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)';   // the prefix is enough for strtotime; text may run on ("29 DecTooth")
        $date = function ($text) use (&$last, &$year, $mon) {
            $text = trim($text);
            if ($text === '' || !preg_match('/^(\d{1,2})\s+(' . $mon . ')/i', $text, $m)) {
                return null;
            }
            $ts = strtotime($m[1] . ' ' . $m[2] . ' ' . $year);
            if ($ts === false) {
                return null;
            }
            $d = Carbon::createFromTimestamp($ts);
            if ($last && $d->lt($last->copy()->subMonths(6))) {
                $year++;
                $d->addYear();
            }
            $last = $d;
            return $d->toDateString();
        };

        foreach ($cards as $card) {
            $h = $xp->query('.//h2|.//h3', $card)->item(0);
            $head = $h ? trim(preg_replace('/\s+/u', ' ', $h->textContent)) : '';
            $row = ['title' => $head, 'starts_on' => null, 'ends_on' => null, 'live_on' => null, 'exam_on' => null,
                'topics' => null, 'videos' => null, 'minutes' => null, 'body' => null, 'link_url' => null, 'link_label' => null];
            if (preg_match('/^(.*?)\s*\(\s*(.+?)\s*[–—-]\s*(.+?)\s*\)\s*$/u', $head, $m)) {
                $row['title'] = $m[1];
                $row['starts_on'] = $date($m[2]);
                $row['ends_on'] = $date($m[3]);
            }
            $text = preg_replace('/\s+/u', ' ', $card->textContent);
            if (preg_match('/Live\s*Class\s*:\s*(\d{1,2}\s+' . $mon . ')/i', $text, $m)) {
                $row['live_on'] = $date($m[1]);
            }
            if (preg_match('/Exam\s*:\s*(\d{1,2}\s+' . $mon . ')/i', $text, $m)) {
                $row['exam_on'] = $date($m[1]);
            }
            if (preg_match('/Recorded\s*Videos?\s*:\s*(\d+)/i', $text, $m)) {
                $row['videos'] = (int) $m[1];
            }
            if (preg_match('/Duration\s*:\s*[>~≈+]?\s*(\d+)/iu', $text, $m)) {
                $row['minutes'] = (int) $m[1];
            }
            $topics = [];
            foreach ($xp->query('.//li', $card) as $li) {
                $t = trim(preg_replace('/\s+/u', ' ', $li->textContent));
                if ($t !== '') {
                    $topics[] = $t;
                }
            }
            $row['topics'] = $topics ? implode("\n", $topics) : null;
            if ($row['title'] === '') {
                $row['title'] = 'Week ' . (count($rows) + 1);
            }
            $rows[] = $row;
        }
        return [$heading, $rows];
    }
}
