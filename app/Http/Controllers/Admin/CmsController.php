<?php

namespace App\Http\Controllers\Admin;

use App\HomeSection;
use App\Http\Controllers\Controller;

class CmsController extends Controller
{
    /** CMS overview: one place to reach every part of the website content. */
    public function index()
    {
        $sections = HomeSection::orderBy('order_num')->orderBy('id')->get();

        $stats = [
            'total'  => $sections->count(),
            'live'   => $sections->where('is_active', 1)->count(),
            'hidden' => $sections->where('is_active', 0)->count(),
            'empty'  => $sections->filter(function ($s) {
                return $s->is_active && $s->item_count === 0;
            })->count(),
        ];

        return view('admin.cms.index', compact('sections', 'stats'));
    }
}
