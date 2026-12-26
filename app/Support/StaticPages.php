<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Static pages (HTML pasted by an admin), published at /{slug}.
 *
 * The public route is the router's fallback, so it only answers addresses no other route or
 * public file has: a page can never take over an existing page of the site. A slug that some
 * route or public file already uses is refused when saving, so the admin isn't left with a page
 * nobody can reach.
 */
class StaticPages
{
    const LAYOUTS = ['full', 'site'];

    /** First path segments the site keeps for itself, whatever routes exist now. */
    const RESERVED = ['admin', 'api', 'app', 'login', 'logout', 'register', 'password', 'storage', 'uploads', 'assets',
        'contents', 'css', 'js', 'images', 'vendor', 'public', 'index.php', 'robots.txt', 'favicon.ico', 'sitemap.xml'];

    public static function ready()
    {
        return Schema::hasTable('static_pages');
    }

    /** "Offer 2027 – Dental!" → "offer-2027-dental". */
    public static function slugify($text)
    {
        return trim(Str::slug((string) $text), '-');
    }

    public static function url($slug)
    {
        return url('/' . $slug);
    }

    /** Why this slug can't be used (a sentence), or null when it's free. $exceptId: the page being edited. */
    public static function slugProblem($slug, $exceptId = null)
    {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            return 'Use only small letters, numbers and dashes, e.g. offer-2027.';
        }
        if (in_array($slug, self::RESERVED, true) || self::routeExists($slug) || file_exists(public_path($slug))) {
            return 'The site already uses /' . $slug . '. Choose another address.';
        }
        $taken = DB::table('static_pages')->where('slug', $slug)->when($exceptId, function ($q) use ($exceptId) {
            $q->where('id', '!=', $exceptId);
        })->exists();
        return $taken ? 'Another static page already uses /' . $slug . '.' : null;
    }

    /** Does a route other than the fallback answer GET /{slug}? (A POST-only route doesn't get in the way.) */
    private static function routeExists($slug)
    {
        try {
            $route = app('router')->getRoutes()->match(Request::create('/' . $slug, 'GET'));
        } catch (HttpException $e) {
            return false;
        }
        return !$route->isFallback;
    }

    /** Methods other than GET/HEAD that some route accepts at this path (for a 405 from the fallback). */
    public static function otherMethods($path)
    {
        $path = '/' . ltrim($path, '/');
        $methods = [];
        foreach (app('router')->getRoutes()->getRoutes() as $route) {
            if ($route->isFallback || !array_diff($route->methods(), ['GET', 'HEAD'])) {
                continue;
            }
            $test = Request::create($path, $route->methods()[0]);
            if ($route->matches($test, false)) {
                $methods = array_merge($methods, array_diff($route->methods(), ['GET', 'HEAD']));
            }
        }
        return array_values(array_unique($methods));
    }

    /** True when the HTML is a whole document (has <html> or a doctype), so it can't go inside the site layout. */
    public static function isDocument($html)
    {
        return (bool) preg_match('/<!doctype\s+html|<html[\s>]/i', (string) $html);
    }

    /** Short record for the activity log (the HTML itself is too long; its size and a hash say whether it changed). */
    public static function snapshot($page)
    {
        return [
            'title' => $page->title, 'slug' => $page->slug, 'layout' => $page->layout, 'status' => (int) $page->status,
            'meta_description' => $page->meta_description,
            'html_size' => strlen((string) $page->html), 'html_md5' => md5((string) $page->html),
        ];
    }
}
