<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Video study marks: 2 per lecture of a batch that the student has opened (table watch_count).
 * Lectures are counted once even when watch_count holds a duplicate row for the same lecture
 * (two page loads at the same moment can both insert one). One rule for the student's result
 * page, the app and Admin → Student summary.
 */
class VideoMarks
{
    const PER_LECTURE = 2;

    public static function forStudent($studentId, $batchId)
    {
        return self::PER_LECTURE * (int) DB::table('watch_count')
            ->where('batch_id', $batchId)->where('user_id', $studentId)
            ->distinct()->count('lecture_id');
    }

    /** student id => marks, for every student with a watch row in the batch. */
    public static function forBatch($batchId)
    {
        return DB::table('watch_count')->where('batch_id', $batchId)
            ->groupBy('user_id')
            ->selectRaw('user_id, count(distinct lecture_id) * ' . self::PER_LECTURE . ' as marks')
            ->pluck('marks', 'user_id');
    }
}
