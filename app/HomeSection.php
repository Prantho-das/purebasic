<?php

namespace App;

use App\Banner;
use App\Visitor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class HomeSection extends Model
{
   

    protected $fillable = [
        'title', 'subtitle', 'description', 'section_type', 'main_image', 'dynamic_data', 'order_num', 'is_active','primary_link'
    ];

    protected $casts = [
        'dynamic_data' => 'array',
    ];

    protected $appends = ['visitor_quotes'];  // Optional, for easy access

    /**
     * Every section type the homepage knows how to render.
     * label  – friendly name shown in the admin
     * icon   – Font Awesome 5 icon
     * hint   – one-line explanation of what the section shows
     * item   – what one content entry is called ("Add mentor", "2 mentors")
     */
    const TYPES = [
        'hero_slider'    => ['label' => 'Hero Slider',        'icon' => 'fa-images',              'item' => 'slide',    'hint' => 'Large banner at the top of the homepage. Each slide has a headline, a button and course cards.'],
        'home_slider'    => ['label' => 'Image Slider',       'icon' => 'fa-film',         'item' => 'slide',    'hint' => 'Simple slider: background image, title, subtitle and a button.'],
        'batch_category' => ['label' => 'Course Categories',  'icon' => 'fa-th-large',            'item' => 'category', 'hint' => 'Grid of course categories with an image and the number of courses.'],
        'batch'          => ['label' => 'Online Batches',     'icon' => 'fa-layer-group',         'item' => 'batch',    'hint' => 'Cards for selected online batches.'],
        'books'          => ['label' => 'Books',              'icon' => 'fa-book',                'item' => 'book',     'hint' => 'Selected books with a cover image and an optional tag.'],
        'mentor'         => ['label' => 'Mentors',            'icon' => 'fa-chalkboard-teacher',  'item' => 'mentor',   'hint' => 'Mentor cards with photo, short bio and an optional YouTube video.'],
        'testimonial'    => ['label' => 'Student Reviews',    'icon' => 'fa-comment-dots',        'item' => 'review',   'hint' => 'Reviews picked from the reviews students submitted.'],
        'notice'         => ['label' => 'Notices',            'icon' => 'fa-bullhorn',            'item' => 'notice',   'hint' => 'Selected notices, each with an optional image.'],
        'locations'      => ['label' => 'Branch Locations',   'icon' => 'fa-map-marker-alt',      'item' => 'location', 'hint' => 'Branches from Website → Locations (Active and shown on homepage), each linking to Google Maps.'],
        'static_design'  => ['label' => 'Stats Counter',      'icon' => 'fa-sort-numeric-up',     'item' => 'counter',  'hint' => 'Up to 3 big numbers such as "5000+ Students", plus a call-to-action box.'],
        // New homepage design (2026). Each keeps its settings and its list in dynamic_data: ['settings' => [...], 'items' => [...]].
        'hero_intro'     => ['label' => 'Hero (new design)',   'icon' => 'fa-star',                'item' => 'number',   'hint' => 'Dark top banner: badge, two-line headline, text, two buttons, up to 3 numbers and a "What are you preparing for?" card listing the tracks from the Batch finder.'],
        'batch_finder'   => ['label' => 'Batch finder',        'icon' => 'fa-filter',              'item' => 'track',    'hint' => 'Website courses as cards with track tabs (e.g. Medicine, Dentistry, BCS) and category chips. Each track groups course categories.'],
        'features'       => ['label' => 'Features grid',       'icon' => 'fa-th',                  'item' => 'feature',  'hint' => 'Grid of small cards, each with an icon, a name and one line of text.'],
        'cta_band'       => ['label' => 'Call-to-action band', 'icon' => 'fa-bullhorn',            'item' => 'button',   'hint' => 'Coloured band with a heading, a short text and up to 2 buttons (e.g. free lecture, free exam).'],
        'steps'          => ['label' => 'Numbered steps',      'icon' => 'fa-list-ol',             'item' => 'step',     'hint' => 'Numbered steps such as "Pick a batch → Pay online → Start".'],
        'contact'        => ['label' => 'Contact',             'icon' => 'fa-address-card',        'item' => 'row',      'hint' => 'Contact details (office, phone, email, hours) beside a "Open in Google Maps" card.'],
    ];

    /** Types that store ['settings' => [...], 'items' => [...]] instead of a plain list. */
    const STRUCTURED = ['hero_intro', 'batch_finder', 'features', 'cta_band', 'steps', 'contact'];

    public function isStructured()
    {
        return in_array($this->section_type, self::STRUCTURED, true);
    }

    /** One-off fields of a structured section (empty array for the others). */
    public function getSettingsAttribute()
    {
        $data = is_array($this->dynamic_data) ? $this->dynamic_data : [];
        return $this->isStructured() && isset($data['settings']) && is_array($data['settings']) ? $data['settings'] : [];
    }

    /** The repeatable entries of a section, for every type. */
    public function getItemsAttribute()
    {
        $data = is_array($this->dynamic_data) ? $this->dynamic_data : [];
        if ($this->isStructured()) {
            return isset($data['items']) && is_array($data['items']) ? array_values($data['items']) : [];
        }
        return array_values($data);
    }

    /** A setting of a structured section, or $default when it is empty. */
    public function setting($key, $default = '')
    {
        $value = $this->settings[$key] ?? null;
        return ($value === null || $value === '') ? $default : $value;
    }

    /**
     * A Google Maps embed URL from what an admin pasted: the "Embed a map" HTML (<iframe src="…">), an
     * embed URL, or a plain maps link with ?q= (turned into an embed of that place). Only https Google
     * Maps embed addresses pass, so the page never frames another site. Returns null when it is not one.
     */
    public static function mapEmbedUrl($value)
    {
        $value = trim((string) $value);
        if ($value === '') return null;
        if (stripos($value, '<iframe') !== false) {
            if (!preg_match('/\ssrc\s*=\s*["\']([^"\']+)["\']/i', $value, $m)) return null;
            $value = $m[1];
        }
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $parts = parse_url($value);
        if (!$parts || strtolower($parts['scheme'] ?? '') !== 'https') return null;
        if (!in_array(strtolower($parts['host'] ?? ''), ['www.google.com', 'google.com', 'maps.google.com'], true)) return null;
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        if (strpos($path, '/maps/embed') === 0) return $value;
        if ($path === '/maps' || $path === '/maps/') {
            if (($query['output'] ?? '') === 'embed') return $value;
            if (!empty($query['q']) && is_string($query['q'])) {
                return 'https://maps.google.com/maps?' . http_build_query(['q' => $query['q'], 'z' => 16, 'output' => 'embed']);
            }
        }
        return null;
    }

    public function getTypeInfoAttribute()
    {
        return self::TYPES[$this->section_type]
            ?? ['label' => ucwords(str_replace('_', ' ', $this->section_type)), 'icon' => 'fa-square', 'item' => 'item', 'hint' => ''];
    }

    public function getItemCountAttribute()
    {
        if ($this->section_type === 'locations') {
            return count($this->location_list);
        }
        return count($this->items);
    }

    /** Entries typed into this section's own content (for every type). */
    public function getStoredItemCountAttribute()
    {
        return count($this->items);
    }

    /**
     * Branches shown by a "locations" section: first every location from Admin → Locations that is
     * Active and ticked "Show on homepage", then any branch typed into the section itself (older
     * entries), skipping names already listed. Each is ['name' => ..., 'url' => http(s) link or null].
     */
    public function getLocationListAttribute()
    {
        $list = [];
        $seen = [];
        $add = function ($name, $url) use (&$list, &$seen) {
            $name = trim((string) $name);
            $key = mb_strtolower($name);
            if ($name === '' || isset($seen[$key])) {
                return;
            }
            $seen[$key] = true;
            $url = trim((string) $url);
            $list[] = ['name' => $name, 'url' => preg_match('#^https?://#i', $url) ? $url : null];
        };
        foreach (Location::where('status', 'active')->where('is_homepage', 1)->orderBy('id')->get() as $loc) {
            $add($loc->name, $loc->map_link);
        }
        foreach ($this->items as $item) {
            $item = (array) $item;
            $add($item['name'] ?? '', $item['map_location'] ?? '');
        }
        return $list;
    }

    public function banners()
    {
        return $this->hasMany(Banner::class, 'section_id');
    }

    public function visitors()
    {
        return $this->hasMany(Visitor::class, 'section_id');
    }

    public function getVisitorQuotesAttribute()
    {
        return $this->visitors->pluck('quote');
    }
}