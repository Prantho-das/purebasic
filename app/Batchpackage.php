<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/*
 * A course as shown on the website. The free-text fields are labelled in Admin → Batch package:
 * fild_1 coverage, fild_2 fees, fild_3 duration, fild_4 content link, fild_5 schedule link,
 * fild_6 discussion (WhatsApp) link, fild_7 root batch id, fild_8 week starts from, fild_9 live (Zoom) link.
 */
class Batchpackage extends Model
{
    public function batch()
    {
        return $this->belongsTo('App\Membership');
    }

    public function getCoverImageAttribute($value)
    {
        if (!empty($value))
            return asset('uploads/user/' . $value);
        else
            return null;
    }

    // Free text for display: no tags, no underscores, tidy spaces around brackets and commas ("12,000" is kept).
    public static function tidy($text)
    {
        $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], ';', (string) $text)));
        $text = trim(preg_replace('/\s+/', ' ', str_replace('_', ' ', $text)));
        return preg_replace(['/\(\s+/', '/\s+\)/', '/\s*,(?=[^\s\d])/'], ['(', ')', ', '], $text);
    }

    // A field that should hold a web address; anything else ("null", "#", "/") counts as empty.
    public static function webLink($value)
    {
        $value = trim((string) $value);
        return preg_match('#^https?://#i', $value) ? $value : null;
    }

    public function isWorkshop()
    {
        return stripos($this->title, 'workshop') !== false;
    }

    // Fees, one entry per option ("7500 Taka (Without Lecture Notes)", "12000 Taka (With Lecture Notes)")
    public function prices()
    {
        return array_values(array_filter(array_map('trim', preg_split('/[;\n]+/', self::tidy($this->fild_2)))));
    }

    public function coverUrl()
    {
        $file = $this->getOriginal('cover_image');
        return $file && is_file(public_path('uploads/user/' . $file)) ? asset('uploads/user/' . $file) : null;
    }

    public function detailsUrl()
    {
        return url('/batch_details/' . $this->batch_id);
    }

    public function enrollUrl()
    {
        return $this->module == 1 ? url('/batch/' . $this->batch_id . '/modules') : url('/student/batch/' . $this->batch_id . '/enroll');
    }

    // Everything a course card needs (website/partials/course_card.blade.php)
    public function card(array $enrolledBatchIds = [])
    {
        return (object) [
            'title'    => $this->title,
            'for'      => self::tidy($this->fild_1),
            'prices'   => $this->prices(),
            'duration' => self::tidy($this->fild_3),
            'type'     => $this->isWorkshop() ? 'workshop' : 'course',
            'cover'    => $this->coverUrl(),
            'details'  => $this->detailsUrl(),
            'enroll'   => $this->enrollUrl(),
            'enrolled' => in_array($this->batch_id, $enrolledBatchIds),
        ];
    }
}
