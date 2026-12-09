<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * Editable content of a website page (Admin → CMS → Pages).
 * The page's sections and fields are defined in config/site_pages.php; this row stores only what the admin saved.
 */
class SitePage extends Model
{
    protected $table = 'site_pages';
    protected $fillable = ['slug', 'content'];
    protected $casts = ['content' => 'array'];

    /** Is the site_pages table there? (false until "php artisan migrate" has been run) */
    public static function tableReady()
    {
        static $ready = null;
        return $ready === null ? ($ready = Schema::hasTable('site_pages')) : $ready;
    }

    /** The page's definition from config/site_pages.php, or null if there is no such page. */
    public static function definition($slug)
    {
        return config('site_pages.pages.' . $slug);
    }

    /** The saved row for a page, if any. */
    public static function findSlug($slug)
    {
        return static::tableReady() ? static::where('slug', $slug)->first() : null;
    }

    /**
     * Everything a page needs to render: for each section its fields (saved value, else the default)
     * plus "_visible". Works even before the table exists (defaults only).
     */
    public static function contentFor($slug)
    {
        $definition = static::definition($slug);
        if (!$definition) return [];

        $row = static::findSlug($slug);
        $saved = $row && is_array($row->content) ? $row->content : [];
        $out = [];

        foreach ($definition['sections'] as $key => $section) {
            $values = $saved[$key] ?? [];
            $data = ['_visible' => empty($section['toggle']) ? true : (bool) ($values['_visible'] ?? true)];
            foreach ($section['fields'] as $name => $field) {
                $data[$name] = array_key_exists($name, $values) ? $values[$name] : ($field['default'] ?? null);
            }
            $out[$key] = $data;
        }

        return $out;
    }
}
