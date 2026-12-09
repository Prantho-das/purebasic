<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * A book on the website. `name` holds the uploaded photo's filename (in public/uploads/book),
 * `title` is the readable name shown to visitors.
 */
class Book extends Model
{
    protected $fillable = ['title', 'name', 'status'];

    /** Title for admin lists and pickers; never shows the image filename. */
    public function getDisplayNameAttribute()
    {
        return $this->title ?: 'Untitled book #' . $this->id;
    }

    public function getImageUrlAttribute()
    {
        return $this->name ? asset('uploads/book/' . $this->name) : asset('assets/images/placeholder.svg');
    }
}
