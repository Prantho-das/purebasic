<?php

namespace App\Support;

use App\Menu;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The homepage popup notice (a picture, optionally a link): which one shows today, to whom, and how often. */
class PopupNotice
{
    const DEFAULT_TIMES = 3;
    const MAX_TIMES = 20;
    const AUDIENCES = ['all' => 'Everyone', 'guest' => 'Only visitors who are not logged in', 'student' => 'Only logged-in students'];

    /** The popup to show on the homepage now, or null. Only popups with a picture are shown. */
    public static function current()
    {
        if (!Schema::hasTable('popup_notices')) {
            return null;
        }
        $today = Carbon::today()->toDateString();
        return DB::table('popup_notices')->where('is_active', 1)->whereNotNull('image')->where('image', '<>', '')
            ->where(function ($q) use ($today) { $q->whereNull('starts_on')->orWhere('starts_on', '<=', $today); })
            ->where(function ($q) use ($today) { $q->whereNull('ends_on')->orWhere('ends_on', '>=', $today); })
            ->whereIn('audience', ['all', Menu::viewerIsStudent() ? 'student' : 'guest'])
            ->orderBy('updated_at', 'desc')->orderBy('id', 'desc')->first();
    }

    /** "Showing now", "Starts 5 Jan", "Ended", "Off". */
    public static function state($p)
    {
        $today = Carbon::today()->toDateString();
        if (!(int) $p->is_active) return ['neutral', 'Off'];
        if (!$p->image) return ['neutral', 'No picture'];
        if ($p->starts_on && $p->starts_on > $today) return ['info', 'Starts ' . Carbon::parse($p->starts_on)->format('j M')];
        if ($p->ends_on && $p->ends_on < $today) return ['neutral', 'Ended'];
        return ['success', 'On'];
    }

    public static function imageUrl($p)
    {
        return $p->image ? asset('uploads/popup/' . $p->image) : null;
    }
}
