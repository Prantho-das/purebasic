@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
@php
    $links = [
        ['url' => route('admin.sections.index'),      'icon' => 'fa-columns',            'title' => 'Homepage Sections', 'text' => 'What appears on the homepage, in which order.'],
        ['url' => route('admin.menus.index'),         'icon' => 'fa-bars',               'title' => 'Menu',              'text' => 'Header and footer navigation links.'],
        ['url' => route('admin.mobile-nav.index'),    'icon' => 'fa-mobile-alt',          'title' => 'Mobile bar',        'text' => 'Icon bar at the bottom of the website on phones.'],
        ['url' => route('admin.pages.index'),         'icon' => 'fa-file-alt',           'title' => 'Pages',             'text' => 'Text, photos and sections of About us, Books, Notices and Contact.'],
        ['url' => route('admin.messages.index'),      'icon' => 'fa-inbox',              'title' => 'Messages',          'text' => 'Messages sent with the Contact page form.'],
        ['url' => url('/admin/all/mentors'),          'icon' => 'fa-chalkboard-teacher', 'title' => 'Mentors',           'text' => 'Mentor profiles used by homepage sections.'],
        ['url' => url('/admin/all/review'),           'icon' => 'fa-comment-dots',       'title' => 'Reviews',           'text' => 'Student reviews shown as testimonials.'],
        ['url' => route('admin.social-media.index'),  'icon' => 'fa-share-alt',          'title' => 'Social Media',      'text' => 'Profile links shown in the site header.'],
        ['url' => route('admin.site-settings.index'), 'icon' => 'fa-cog',                'title' => 'Site Settings',     'text' => 'Logo, description, phone and email.'],
        ['url' => route('admin.subscribers.index'),   'icon' => 'fa-envelope-open-text', 'title' => 'Subscribers',       'text' => 'Newsletter sign-ups. Search and export.'],
        ['url' => route('admin.locations.index'),     'icon' => 'fa-map-marker-alt',     'title' => 'Locations',         'text' => 'Branches listed in the homepage locations section.'],
    ];
@endphp
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Website Content', 'subtitle' => 'Manage everything visitors see on the website.'])
        @slot('actions')
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-light"><i class="fas fa-external-link-alt"></i> View website</a>
            <a href="{{ route('admin.sections.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> New homepage section</a>
        @endslot
    @endcomponent

    <div class="cms-stats">
        <div class="cms-stat"><span><i class="cms-dot primary"></i> Homepage sections</span><b>{{ $stats['total'] }}</b></div>
        <div class="cms-stat"><span><i class="cms-dot success"></i> Visible</span><b>{{ $stats['live'] }}</b></div>
        <div class="cms-stat"><span><i class="cms-dot"></i> Hidden</span><b>{{ $stats['hidden'] }}</b></div>
        <div class="cms-stat"><span><i class="cms-dot {{ $stats['empty'] ? 'warning' : '' }}"></i> Visible but empty</span><b>{{ $stats['empty'] }}</b></div>
    </div>

    <div class="row">
        <div class="col-xl-7">
            <div class="cms-card flush">
                <div class="cms-card-head">
                    <h2 class="cms-card-title"><i class="fas fa-columns"></i> Homepage, top to bottom</h2>
                    <a href="{{ route('admin.sections.index') }}" class="btn btn-sm btn-light">Reorder &amp; manage</a>
                </div>
                @forelse ($sections as $section)
                    @php $info = $section->type_info; @endphp
                    <div class="cms-section-row {{ $section->is_active ? '' : 'is-hidden' }}">
                        <div class="cms-section-main">
                            <span class="cms-tile-icon"><i class="fas {{ $info['icon'] }}" aria-hidden="true"></i></span>
                            <div style="min-width:0">
                                <div class="cms-section-title">{{ $section->title }}</div>
                                <div class="cms-section-meta">
                                    <span>{{ $info['label'] }}</span>
                                    @if ($section->is_active)
                                        <span class="cms-badge cms-badge-live"><i class="fas fa-circle"></i> Visible</span>
                                    @else
                                        <span class="cms-badge cms-badge-hidden"><i class="fas fa-circle"></i> Hidden</span>
                                    @endif
                                    @if ($section->item_count === 0)
                                        <span class="cms-badge cms-badge-warn"><i class="fas fa-exclamation"></i> No content</span>
                                    @else
                                        <span>{{ $section->item_count }} {{ \Illuminate\Support\Str::plural($info['item'], $section->item_count) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('admin.sections.data-input', $section->id) }}" class="btn btn-sm btn-light"><i class="fas fa-pen"></i> Edit</a>
                    </div>
                @empty
                    <div class="cms-empty">
                        <div class="icon"><i class="fas fa-columns"></i></div>
                        <h3>No homepage sections yet</h3>
                        <p>Add a section to start building the homepage.</p>
                        <a href="{{ route('admin.sections.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add section</a>
                    </div>
                @endforelse
            </div>
        </div>
        <div class="col-xl-5">
            <div class="cms-card">
                <h2 class="cms-card-title"><i class="fas fa-th-large"></i> Manage</h2>
                <p class="cms-card-desc">Jump to any part of the website content.</p>
                <div class="cms-tiles" style="grid-template-columns:repeat(auto-fill,minmax(200px,1fr))">
                    @foreach ($links as $link)
                        <a href="{{ $link['url'] }}" class="cms-tile">
                            <span class="cms-tile-icon"><i class="fas {{ $link['icon'] }}" aria-hidden="true"></i></span>
                            <span><strong>{{ $link['title'] }}</strong><small>{{ $link['text'] }}</small></span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
