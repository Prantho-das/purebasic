<?php

namespace App\Http\Controllers\Admin\Concerns;

trait ReturnsToList
{
    /**
     * After an action, go back to the filtered list it came from (the previous URL, only when it
     * is that list on this site); otherwise to the plain list.
     */
    protected function listUrl($path)
    {
        $list = url($path);
        $previous = url()->previous();
        if ($previous === $list || strpos($previous, $list . '?') === 0) {
            return $previous;
        }
        return $path;
    }
}
