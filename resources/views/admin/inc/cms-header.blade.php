{{--
    Standard CMS page header.
    @component('admin.inc.cms-header', ['title' => '...', 'subtitle' => '...', 'crumbs' => ['Label' => url, 'Current' => null]])
        @slot('actions') ...buttons... @endslot
    @endcomponent
--}}
@php
    $nav = [
        ['Overview',          'fa-th-large',            route('admin.cms.index'),            ['admin/cms']],
        ['Homepage Sections', 'fa-columns',             route('admin.sections.index'),       ['admin/sections*']],
        ['Menu',              'fa-bars',                route('admin.menus.index'),          ['admin/menus*']],
        ['Mobile bar',        'fa-mobile-alt',          route('admin.mobile-nav.index'),     ['admin/mobile-nav*']],
        ['Pages',             'fa-file-alt',            route('admin.pages.index'),          ['admin/pages*']],
        ['Static pages',      'fa-code',                route('admin.static-pages.index'),   ['admin/static-pages*']],
        ['Popup notice',      'fa-window-restore',      route('admin.popup-notices.index'),  ['admin/popup-notices*']],
        ['Messages',          'fa-inbox',               route('admin.messages.index'),       ['admin/messages*']],
        ['Mentors',           'fa-chalkboard-teacher',  url('/admin/all/mentors'),           ['admin/all/mentors', 'admin/*/mentor*']],
        ['Reviews',           'fa-comment-dots',        url('/admin/all/review'),            ['admin/all/review', 'admin/*/review*']],
        ['Locations',         'fa-map-marker-alt',      route('admin.locations.index'),      ['admin/locations*']],
        ['Social Media',      'fa-share-alt',           route('admin.social-media.index'),   ['admin/social-media*']],
        ['Site Settings',     'fa-cog',                 route('admin.site-settings.index'),  ['admin/site-settings*']],
        ['Subscribers',       'fa-envelope-open-text',  route('admin.subscribers.index'),    ['admin/subscribers*']],
    ];
    $crumbs = $crumbs ?? [];
@endphp
<nav class="cms-crumbs" aria-label="Breadcrumb">
    <a href="{{ url('/admin') }}">Dashboard</a>
    <span class="sep">/</span>
    <a href="{{ route('admin.cms.index') }}">CMS</a>
    @foreach ($crumbs as $label => $link)
        <span class="sep">/</span>
        @if ($link && !$loop->last)
            <a href="{{ $link }}">{{ $label }}</a>
        @else
            <span class="current" aria-current="page">{{ $label }}</span>
        @endif
    @endforeach
</nav>

<nav class="cms-nav" aria-label="CMS sections">
    @foreach ($nav as [$label, $icon, $href, $patterns])
        @php $active = request()->is(...$patterns); @endphp
        <a href="{{ $href }}" class="{{ $active ? 'active' : '' }}" @if ($active) aria-current="page" @endif>
            <i class="fas {{ $icon }}" aria-hidden="true"></i>{{ $label }}
        </a>
    @endforeach
</nav>

<div class="cms-head">
    <div>
        <h1>{{ $title }}</h1>
        @if (!empty($subtitle))<p>{{ $subtitle }}</p>@endif
        {{ $meta ?? '' }}
    </div>
    @if (isset($actions) && trim($actions) !== '')
        <div class="cms-head-actions">{{ $actions }}</div>
    @endif
</div>

@include('admin.inc.cms-alerts')
