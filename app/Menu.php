<?php

namespace App;

use App\Batchpackage;
use App\Book;
use App\LectureSheet;
use App\Membership;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $fillable = [
        'name', 'slug', 'menu_type', 'parent_id', 'sort_order', 'link_type',
        'custom_url', 'model_name', 'route_name', 'batch_id', 'class_id', 'book_id', 'is_active','batch_category_id',
        'visibility',
    ];

    /** Who sees an item (menus.visibility). */
    const VISIBILITY = [
        'all'     => ['label' => 'Everyone',                  'short' => 'Everyone',      'hint' => 'Logged in or not.'],
        'guest'   => ['label' => 'Only when not logged in',   'short' => 'Logged out',    'hint' => 'e.g. Login, Register. Hidden once a student logs in.'],
        'student' => ['label' => 'Only logged-in students',   'short' => 'Logged in',     'hint' => 'e.g. My exams, Question bank. Hidden from visitors.'],
    ];

    private static $viewer;

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function parent()
    {
        return $this->belongsTo(Menu::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Menu::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /** Sub-items shown on the website: switched-off ones, and ones not for this visitor, are left out (the admin list uses children). */
    public function visibleChildren()
    {
        return $this->children()->where('is_active', true)->whereIn('visibility', self::visibleValues());
    }

    /**
     * The items of one menu (header, other, footer) for the person viewing the page: shown ones,
     * for everyone or for this visitor's state (logged in or not), with their sub-items.
     */
    public static function forSite($type)
    {
        return static::ofType($type)->root()->active()->whereIn('visibility', self::visibleValues())
            ->orderBy('sort_order')->orderBy('id')->with('visibleChildren')->get();
    }

    /** Is a student logged in? The same test the header uses for its avatar menu. Once per request. */
    public static function viewerIsStudent()
    {
        if (self::$viewer === null || self::$viewer['id'] !== session('id')) {
            $id = session('id');
            self::$viewer = ['id' => $id, 'student' => $id ? Student::where('id', $id)->exists() : false];
        }
        return self::$viewer['student'];
    }

    /** visibility values shown to this visitor. */
    public static function visibleValues()
    {
        return ['all', self::viewerIsStudent() ? 'student' : 'guest'];
    }

    public function getVisibilityLabelAttribute()
    {
        return self::VISIBILITY[$this->visibility ?: 'all']['short'] ?? 'Everyone';
    }

    public function allChildren()
    {
        return $this->children()->with('allChildren');
    }

    public function scopeActive(Builder $query)
    {
        $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, $type)
    {
        $query->where('menu_type', $type);
    }

    public function scopeRoot(Builder $query)
    {
        $query->whereNull('parent_id');
    }

    // Helper for depth (used in views)
    public function getDepthAttribute()
    {
        return $this->parent ? $this->parent->depth + 1 : 0;
    }

    // Update getUrlAttribute for specific item links
    public function getUrlAttribute()
    {
        if ($this->link_type === 'custom' && $this->custom_url) {
            return $this->custom_url;
        }

        if ($this->link_type === 'model') {
            // For specific items: Use show route with ID
            if ($this->batch_id) {
                // batch_id holds a batchpackages row id (that's what the menu form offers), but the
                // batch_details page expects the package's membership id (batchpackages.batch_id).
                $membershipId = Batchpackage::where('id', $this->batch_id)->value('batch_id');
                return $membershipId ? url('batch_details/' . $membershipId) : '#';
            }
            if ($this->batch_category_id) {
                return url('batches/category').'/'. $this->batch_category_id;
           }
            if ($this->class_id) {
              // return route(strtolower($this->model_name) . '.show', $this->class_id);
            }
            if ($this->book_id) {
               // return route(strtolower($this->model_name) . '.show', $this->book_id);
            }
            // Fallback to index if no specific ID
            if ($this->model_name && $this->route_name) {
               return route($this->route_name);
            }
        }

        return '#';
    }

    // Optional: Relationships for the specific models (for eager loading if needed)
    public function batch()
    {
        return $this->belongsTo(Membership::class);
    }

    public function lectureSheet()  // 'class' is reserved, so use 'clazz'
    {
        return $this->belongsTo(LectureSheet::class);  // Assume your Class model is aliased as Class_
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }
}
