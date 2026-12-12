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

    /** Longest stored designation (HTML) the column takes: 255 until the widening migration has run. */
    public static function designationMax()
    {
        static $max = null;
        if ($max === null) {
            $type = \Illuminate\Support\Facades\DB::selectOne("SELECT DATA_TYPE AS t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mentors' AND COLUMN_NAME = 'designation'");
            $max = $type && strtolower($type->t) === 'text' ? 60000 : 255;
        }
        return $max;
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
