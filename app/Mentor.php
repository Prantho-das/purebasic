<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Mentor extends Model
{
    /** True once the serial migration has run (the code works before it, in the old order). */
    public static function hasSerial()
    {
        static $has = null;
        return $has ?? ($has = Schema::hasColumn('mentors', 'serial'));
    }

    /**
     * Website and admin order: the admin's serial (1 first), then mentors without one,
     * newest edit first, as before.
     */
    public function scopeOrdered($query)
    {
        if (static::hasSerial()) {
            $query->orderByRaw('serial IS NULL')->orderBy('serial');
        }
        return $query->orderBy('updated_at', 'desc')->orderBy('id', 'desc');
    }
}
