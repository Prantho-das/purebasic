<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * The notices a student sees: website ("public") notices, sent to everyone, plus those of the batches
 * they are actively enrolled in (approved, running).
 * Read = opened ("Check now") or marked as read, kept in notification_history.
 * Used by the header bell; the Notices page shows the same notices in full.
 */
class StudentNotices
{
    /** Batch ids (as stored in notices.batch_id) the student may see notices of. */
    public static function batchIds($studentId)
    {
        return DB::table('batch_students')->where('student_id', $studentId)->where('enroll_status', 1)
            ->where('subscription_end', '>=', Carbon::now())->distinct()->pluck('batch_id')
            ->map(function ($id) { return (string) $id; })->all();
    }

    /** batch_id values of the notices the student may see: their batches and the website ("public"). */
    public static function audience($studentId)
    {
        return array_merge(['public'], self::batchIds($studentId));
    }

    /** All notices the student may see, newest first (columns as the Notices page needs them). */
    public static function visible($studentId)
    {
        return DB::table('notices')->whereIn('batch_id', self::audience($studentId))->where('status', 1)
            ->orderBy('updated_at', 'desc')->orderBy('id', 'desc')
            ->get(['id', 'batch_id', 'batch_name', 'name', 'notice', 'link', 'updated_at']);
    }

    /** ['items' => latest notices (read flag, plain excerpt), 'unread' => count, 'total' => count] */
    public static function summary($studentId, $limit = 8)
    {
        $all = self::visible($studentId);
        $read = array_flip(DB::table('notification_history')->where('user_id', $studentId)
            ->whereIn('notice_id', $all->pluck('id')->all())->pluck('notice_id')->all());

        $items = $all->take($limit)->map(function ($n) use ($read) {
            $text = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], ' ', (string) $n->notice)))));
            return (object) [
                'id' => $n->id,
                'title' => trim((string) $n->name) ?: 'Notice',
                'course' => $n->batch_id === 'public' ? 'Everyone' : trim((string) $n->batch_name),
                'excerpt' => \Illuminate\Support\Str::limit($text, 110),
                'at' => $n->updated_at ? Carbon::parse($n->updated_at) : null,
                'unread' => !isset($read[$n->id]),
            ];
        });

        return ['items' => $items, 'unread' => $all->count() - count($read), 'total' => $all->count()];
    }

    /** Mark every notice the student can see as read. Returns how many were new. */
    public static function markAllRead($studentId)
    {
        $ids = self::visible($studentId)->pluck('id')->all();
        $done = DB::table('notification_history')->where('user_id', $studentId)->whereIn('notice_id', $ids)->pluck('notice_id')->all();
        $new = array_values(array_diff($ids, $done));
        $now = Carbon::now();
        foreach (array_chunk($new, 200) as $chunk) {
            DB::table('notification_history')->insert(array_map(function ($id) use ($studentId, $now) {
                return ['user_id' => $studentId, 'notice_id' => $id, 'created_at' => $now, 'updated_at' => $now];
            }, $chunk));
        }
        return count($new);
    }
}
