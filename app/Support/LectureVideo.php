<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

/**
 * Which video a lecture plays, and where an uploaded one is kept.
 *
 * - An uploaded file (lecture_sheets.video_file) plays when there is one; otherwise YouTube
 *   (youtube_video_id, or the id inside the stored embed), otherwise the stored embed as it is.
 * - Files live in storage/app/lecture-videos, outside the public folder: nobody can open them by
 *   their name. Pages get a signed link that expires (STREAM_HOURS), and LectureVideoController
 *   streams the file with byte ranges, so the player can seek without downloading all of it.
 * - Admins upload in pieces (UPLOAD_PIECE), so a big file passes the server's upload limit.
 */
class LectureVideo
{
    const STREAM_HOURS = 12;
    const MAX_BYTES = 4 * 1024 * 1024 * 1024;        // 4 GB
    const TYPES = ['mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'webm' => 'video/webm'];

    public static function dir()
    {
        return storage_path('app/lecture-videos');
    }

    public static function tmpDir()
    {
        return self::dir() . DIRECTORY_SEPARATOR . 'incoming';
    }

    /** 'file', 'youtube', 'embed' or null (no video). */
    public static function kind($sheet)
    {
        if (self::hasFile($sheet)) return 'file';
        if (self::youtubeId($sheet)) return 'youtube';
        if (trim((string) ($sheet->video ?? '')) !== '') return 'embed';
        return null;
    }

    public static function hasFile($sheet)
    {
        return !empty($sheet->video_file) && is_file(self::path($sheet));
    }

    /** Has the lecture any video at all (for "video" badges on lecture lists). */
    public static function has($sheet)
    {
        return !empty($sheet->video_file) || !empty($sheet->youtube_video_id) || trim((string) ($sheet->video ?? '')) !== '';
    }

    /** The YouTube id: the one in the stored embed first (what the lecture page has always played), else youtube_video_id. */
    public static function youtubeId($sheet)
    {
        if (preg_match('~youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})~', (string) ($sheet->video ?? ''), $m)) return $m[1];
        $id = trim((string) ($sheet->youtube_video_id ?? ''));
        return preg_match('~^[A-Za-z0-9_-]{11}$~', $id) ? $id : null;
    }

    public static function path($sheet)
    {
        return self::dir() . DIRECTORY_SEPARATOR . basename((string) $sheet->video_file);
    }

    public static function mime($sheet)
    {
        return self::TYPES[strtolower(pathinfo((string) $sheet->video_file, PATHINFO_EXTENSION))] ?? 'video/mp4';
    }

    /** A link to the file that works for STREAM_HOURS. */
    public static function streamUrl($sheet)
    {
        return URL::temporarySignedRoute('lecture.video', now()->addHours(self::STREAM_HOURS), ['id' => $sheet->id]);
    }

    public static function ready()
    {
        return Schema::hasColumn('lecture_sheets', 'video_file');
    }

    // ----- upload ------------------------------------------------------------------------------

    /** Size of each uploaded piece: below the server's upload limits, at most 8 MB. */
    public static function piece()
    {
        $limit = min(self::iniBytes(ini_get('upload_max_filesize')), self::iniBytes(ini_get('post_max_size')));
        $piece = min(8 * 1024 * 1024, $limit - 512 * 1024);
        return max(512 * 1024, $piece);
    }

    private static function iniBytes($v)
    {
        $v = trim((string) $v);
        if ($v === '' || $v === '0' || $v === '-1') return PHP_INT_MAX;
        $n = (float) $v;
        switch (strtolower(substr($v, -1))) {
            case 'g': $n *= 1024;
            // no break
            case 'm': $n *= 1024;
            // no break
            case 'k': $n *= 1024;
        }
        return (int) $n;
    }

    /** Is this really a video the browser can play? Looks at the first bytes, not the name. */
    public static function looksLikeVideo($path, $ext)
    {
        $h = @fopen($path, 'rb');
        if (!$h) return false;
        $head = fread($h, 12);
        fclose($h);
        if (strlen($head) < 12) return false;
        if ($ext === 'webm') return substr($head, 0, 4) === "\x1A\x45\xDF\xA3";
        return substr($head, 4, 4) === 'ftyp';   // MP4 / M4V
    }

    public static function sizeText($bytes)
    {
        if ($bytes >= 1073741824) return round($bytes / 1073741824, 2) . ' GB';
        if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
        return max(1, round($bytes / 1024)) . ' KB';
    }
}
