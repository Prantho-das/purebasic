<?php

namespace App\Http\Controllers;

use App\Support\LectureVideo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Streams a lecture's uploaded video to the player (App\Support\LectureVideo).
 *
 * Only through a signed link that expires: a page that shows the lecture makes one after its own
 * access check. A premium lecture also needs a logged-in student (or admin) in this browser, so a
 * copied link does not play elsewhere. Byte ranges are served, so the player can seek.
 */
class LectureVideoController extends Controller
{
    public function stream($id)
    {
        $sheet = DB::table('lecture_sheets')->where('id', (int) $id)->first();
        abort_unless($sheet && LectureVideo::hasFile($sheet), 404);
        if (strtolower((string) $sheet->member_type) !== 'free' && !session('id') && !Auth::check()) {
            abort(403);
        }
        return response()->file(LectureVideo::path($sheet), [
            'Content-Type' => LectureVideo::mime($sheet),
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=3600',
            'X-Robots-Tag' => 'noindex, nofollow',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
