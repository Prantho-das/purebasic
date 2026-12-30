<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityLog;
use App\Support\LectureVideo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Admin → Lectures → edit: upload a video file for a lecture, piece by piece (so a file of
 * several GB passes the server's upload limit), or remove it. Rules: App\Support\LectureVideo.
 *
 * The browser sends each piece with the byte offset it starts at. The server appends it only if
 * the offset is where the file so far ends; otherwise it answers with that size and the browser
 * carries on from there (a lost connection, a reloaded page with the same file).
 */
class LectureVideoController extends Controller
{
    public function upload(Request $request, $id)
    {
        $sheet = $this->sheet($id);
        $request->validate([
            'upload' => ['required', 'regex:/^[A-Za-z0-9]{16,40}$/'],
            'offset' => 'required|integer|min:0',
            'size' => 'required|integer|min:1|max:' . LectureVideo::MAX_BYTES,
            'name' => 'required|string|max:190',
            'piece' => 'required|file',
        ], ['size.max' => 'The video can be at most ' . LectureVideo::sizeText(LectureVideo::MAX_BYTES) . '.']);

        $ext = strtolower(pathinfo($request->input('name'), PATHINFO_EXTENSION));
        if (!isset(LectureVideo::TYPES[$ext])) {
            return response()->json(['error' => 'Upload an MP4 or WebM video (MP4 with H.264 plays on every phone and browser).'], 422);
        }
        $piece = $request->file('piece');
        if (!$piece->isValid()) {
            return response()->json(['error' => 'A piece of the file did not arrive. Try again.'], 422);
        }

        $dir = LectureVideo::tmpDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $this->cleanOldPieces($dir);
        $part = $dir . DIRECTORY_SEPARATOR . $sheet->id . '_' . $request->input('upload') . '.part';
        $size = (int) $request->input('size');
        $offset = (int) $request->input('offset');

        clearstatcache(true, $part);
        $have = is_file($part) ? filesize($part) : 0;
        if ($offset !== $have) {
            return response()->json(['offset' => $have], 409);   // carry on from here
        }
        if ($offset === 0 && disk_free_space($dir) !== false && disk_free_space($dir) < $size + 200 * 1024 * 1024) {
            return response()->json(['error' => 'The server does not have enough free disk space for this video.'], 507);
        }

        $in = fopen($piece->getRealPath(), 'rb');
        $out = fopen($part, 'ab');
        if (!$in || !$out || !flock($out, LOCK_EX)) {
            return response()->json(['error' => 'The server could not save the piece. Try again.'], 500);
        }
        stream_copy_to_stream($in, $out);
        fflush($out);
        flock($out, LOCK_UN);
        fclose($out);
        fclose($in);

        clearstatcache(true, $part);
        $have = filesize($part);
        if ($have > $size) {
            @unlink($part);
            return response()->json(['error' => 'The upload went wrong (more data than the file has). Start again.'], 422);
        }
        if ($have < $size) {
            return response()->json(['offset' => $have]);
        }

        // complete
        if (!LectureVideo::looksLikeVideo($part, $ext)) {
            @unlink($part);
            return response()->json(['error' => 'This file is not an MP4 or WebM video.'], 422);
        }
        $name = Str::random(40) . '.' . $ext;
        if (!@rename($part, LectureVideo::dir() . DIRECTORY_SEPARATOR . $name)) {
            @unlink($part);
            return response()->json(['error' => 'The server could not store the video. Try again.'], 500);
        }
        $old = $sheet->video_file;
        $data = ['video_file' => $name, 'video_file_size' => $size, 'video_file_name' => mb_substr(basename($request->input('name')), 0, 190),
            'video_uploaded_at' => Carbon::now()];
        DB::table('lecture_sheets')->where('id', $sheet->id)->update($data + ['updated_at' => Carbon::now()]);
        if ($old && $old !== $name) {
            @unlink(LectureVideo::dir() . DIRECTORY_SEPARATOR . basename($old));
        }
        ActivityLog::record('lecture.video_upload', 'lecture_sheets', $sheet->id, $old ? ['video_file_name' => $sheet->video_file_name] : null,
            ['video_file_name' => $data['video_file_name'], 'size' => $size]);
        return response()->json(['done' => true, 'offset' => $size, 'message' => 'Video uploaded. Students now see it instead of the YouTube video.']);
    }

    public function remove($id)
    {
        $sheet = $this->sheet($id);
        if ($sheet->video_file) {
            @unlink(LectureVideo::dir() . DIRECTORY_SEPARATOR . basename($sheet->video_file));
            DB::table('lecture_sheets')->where('id', $sheet->id)->update(['video_file' => null, 'video_file_size' => null, 'video_file_name' => null,
                'video_uploaded_at' => null, 'updated_at' => Carbon::now()]);
            ActivityLog::record('lecture.video_remove', 'lecture_sheets', $sheet->id, ['video_file_name' => $sheet->video_file_name], null);
        }
        return redirect('/admin/edit/lecture-sheet/' . $sheet->id)->with('success', 'Uploaded video removed.'
            . (LectureVideo::youtubeId($sheet) ? ' Students see the YouTube video again.' : ' This lecture has no video now.'));
    }

    private function sheet($id)
    {
        abort_unless(LectureVideo::ready(), 409);
        $s = DB::table('lecture_sheets')->where('id', (int) $id)->first();
        abort_unless($s, 404);
        return $s;
    }

    /** Pieces of uploads given up more than two days ago. */
    private function cleanOldPieces($dir)
    {
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*.part') ?: [] as $f) {
            if (@filemtime($f) < time() - 2 * 86400) {
                @unlink($f);
            }
        }
    }
}
