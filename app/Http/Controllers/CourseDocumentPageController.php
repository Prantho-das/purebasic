<?php

namespace App\Http\Controllers;

use App\Services\Admin\CourseDocuments as Docs;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Public pages for documents built in Admin → Courses (class schedules, course content).
 * Course cards link here through their schedule/content link. A draft is shown only to a
 * signed-in admin, as a preview.
 */
class CourseDocumentPageController extends Controller
{
    public function show($slug, $kind)   // the route's {kind} default comes after {slug}
    {
        $k = Docs::kind($kind);
        abort_unless(Schema::hasTable('course_documents'), 404);
        $doc = DB::table('course_documents')->where('kind', $kind)->where('slug', $slug)->first();
        abort_unless($doc, 404);
        $preview = !(int) $doc->status;
        abort_if($preview && !Auth::guard('web')->check(), 404);

        $items = Docs::items($doc->id);
        $today = now()->toDateString();

        return response()
            ->view('course_docs.' . $kind, compact('k', 'doc', 'items', 'preview', 'today'))
            ->header('X-Robots-Tag', $preview ? 'noindex, nofollow' : 'all');
    }
}
