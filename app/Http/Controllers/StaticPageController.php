<?php

namespace App\Http\Controllers;

use App\Support\StaticPages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

/**
 * Static pages at /{slug}. This is the router's fallback: it runs only when no other route
 * matches, and anything that isn't a static page gets the usual 404. A draft is shown only to
 * a signed-in admin, as a preview.
 */
class StaticPageController extends Controller
{
    public function show(Request $request)
    {
        $slug = trim($request->path(), '/');
        $page = preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) && StaticPages::ready()
            ? DB::table('static_pages')->where('slug', $slug)->first() : null;
        if ($page && !(int) $page->status && !Auth::guard('web')->check()) {
            $page = null;   // a draft: admins only
        }
        if (!$page) {
            // The fallback is tried before Laravel looks at other methods, so a GET to a
            // POST-only address lands here: answer 405 as it would without the fallback.
            $methods = StaticPages::otherMethods($request->path());
            if ($methods) {
                throw new MethodNotAllowedHttpException($methods);
            }
            abort(404);
        }
        $preview = !(int) $page->status;

        $robots = $preview ? 'noindex, nofollow' : 'all';
        if ($page->layout === 'full') {
            $html = (string) $page->html;
            if ($preview) {
                $bar = '<div style="position:sticky;top:0;z-index:2147483647;background:#fffaeb;color:#b54708;border-bottom:1px solid #fedf89;'
                    . 'font:14px/1.4 system-ui,sans-serif;padding:8px;text-align:center">Draft preview: only admins can see this page.</div>';
                $html = preg_match('/<body[^>]*>/i', $html) ? preg_replace('/<body[^>]*>/i', '$0' . $bar, $html, 1) : $bar . $html;
            }
            return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8')->header('X-Robots-Tag', $robots);
        }
        return response()->view('static_page', compact('page', 'preview'))->header('X-Robots-Tag', $robots);
    }
}
