@extends('layouts.register')
@section('content')
{{-- Courses page: /batches and /batches/category/{id}. Styles in public/assets/css/courses.css. --}}
<link rel="stylesheet" href="{{ asset('assets/css/courses.css') }}?v=3">

@php
    $enrolledBatches = $enrolledBatches ?? [];
    $categories = $categories ?? collect();
    $category = $category ?? null;
    $categoryId = $categoryId ?? null;
    $pageTitle = $category ? $category->name : 'All courses';

    $svg = function ($paths) {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths . '</svg>';
    };
    $ic = [
        'cap'    => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/><path d="M22 10v6"/>',
        'board'  => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/><path d="m7 10 3 3 7-7"/>',
        'users'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'tag'    => '<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'arrow'  => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
        'check'  => '<path d="M20 6 9 17l-5-5"/>',
    ];

    // One card's worth of tidy data from the package's free-text fields.
    $cards = $batchpackages->map(function ($b) use ($enrolledBatches) {
        $clean = function ($text) {
            $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], ';', (string) $text)));
            $text = trim(preg_replace('/\s+/', ' ', str_replace('_', ' ', $text)));
            return preg_replace(['/\(\s+/', '/\s+\)/', '/\s*,(?=[^\s\d])/'], ['(', ')', ', '], $text);
        };
        $prices = array_values(array_filter(array_map('trim', preg_split('/[;\n]+/', $clean($b->fild_2)))));
        $isWorkshop = stripos($b->title, 'workshop') !== false;
        $cover = $b->cover_image && is_file(public_path('uploads/user/' . $b->cover_image)) ? asset('uploads/user/' . $b->cover_image) : null;

        return (object) [
            'title'    => $b->title,
            'for'      => $clean($b->fild_1),
            'prices'   => $prices,
            'duration' => $clean($b->fild_3),
            'type'     => $isWorkshop ? 'workshop' : 'course',
            'cover'    => $cover,
            'details'  => url('/batch_details/' . $b->batch_id),
            'enroll'   => $b->module == 1 ? url('/batch/' . $b->batch_id . '/modules') : url('/student/batch/' . $b->batch_id . '/enroll'),
            'enrolled' => in_array($b->batch_id, $enrolledBatches),
        ];
    });
    $counts = ['all' => $cards->count(), 'course' => $cards->where('type', 'course')->count(), 'workshop' => $cards->where('type', 'workshop')->count()];
@endphp

{{-- 1. Page banner --}}
<section class="common-banner-main courses-page-banner" data-background="{{ asset('assets/images/search/breadcrumbs-bg.png') }}">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-12">
                <div class="ed-breadcrumbs__content">
                    <h1 class="ed-breadcrumbs__title">{{ $pageTitle }}</h1>
                    <nav aria-label="Breadcrumb">
                        <ul class="ed-breadcrumbs__menu">
                            <li class="active"><a href="{{ url('/') }}">Home</a></li>
                            <li aria-hidden="true">/</li>
                            @if ($category)
                                <li class="active"><a href="{{ route('batches') }}">Courses</a></li>
                                <li aria-hidden="true">/</li>
                            @endif
                            <li aria-current="page">{{ $pageTitle }}</li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 2. Toolbar + course grid --}}
<section class="courses-list">
    <div class="container ed-container-expand">

        <div class="courses-head">
            <div>
                <div class="section-title-space courses-sub">
                    <div class="section-sub-title"><h6>Learn online with expert mentors</h6></div>
                </div>
                <h2 class="courses-h2">Choose your <span class="courses-mark">course</span></h2>
                <p class="courses-lead">Post-graduation batches and short clinical workshops. Open a course to see its lectures, schedule and mentors.</p>
            </div>
        </div>

        @if ($categories->count() > 1)
            <nav class="courses-cats" aria-label="Course categories">
                <a href="{{ route('batches') }}" class="{{ $categoryId === null ? 'is-active' : '' }}" @if($categoryId === null) aria-current="page" @endif>All categories</a>
                @foreach ($categories as $cat)
                    <a href="{{ url('/batches/category/' . $cat->id) }}" class="{{ (string) $categoryId === (string) $cat->id ? 'is-active' : '' }}" @if((string) $categoryId === (string) $cat->id) aria-current="page" @endif>{{ $cat->name }}</a>
                @endforeach
            </nav>
        @endif

        @if ($cards->isNotEmpty())
            <div class="courses-toolbar">
                <div class="courses-filter" role="group" aria-label="Show">
                    <button type="button" class="is-active" data-filter="all" aria-pressed="true">All <span>{{ $counts['all'] }}</span></button>
                    @if ($counts['course'] && $counts['workshop'])
                        <button type="button" data-filter="course" aria-pressed="false">Courses <span>{{ $counts['course'] }}</span></button>
                        <button type="button" data-filter="workshop" aria-pressed="false">Workshops <span>{{ $counts['workshop'] }}</span></button>
                    @endif
                </div>
                <label class="courses-search">
                    <span class="sr-only">Search courses</span>
                    {!! $svg($ic['search']) !!}
                    <input type="search" id="coursesSearch" placeholder="Search courses, e.g. implant, FCPS" autocomplete="off">
                </label>
            </div>

            <p class="courses-count" id="coursesCount" aria-live="polite">Showing {{ $counts['all'] }} {{ \Illuminate\Support\Str::plural('course', $counts['all']) }}</p>

            <div class="row courses-grid" id="coursesGrid">
                @foreach ($cards as $c)
                    <div class="col-xl-4 col-md-6 col-12 courses-col" data-type="{{ $c->type }}" data-search="{{ strtolower($c->title . ' ' . $c->for . ' ' . implode(' ', $c->prices)) }}">
                        <article class="course-card">
                            <a href="{{ $c->details }}" class="course-card__media {{ $c->cover ? 'has-cover' : 'is-' . $c->type }}" tabindex="-1" aria-hidden="true">
                                @if ($c->cover)
                                    <img src="{{ $c->cover }}" alt="" loading="lazy">
                                @else
                                    <span class="course-card__icon">{!! $svg($c->type === 'workshop' ? $ic['board'] : $ic['cap']) !!}</span>
                                @endif
                                <span class="course-card__type">{{ $c->type === 'workshop' ? 'Workshop' : 'Course' }}</span>
                                @if ($c->enrolled)
                                    <span class="course-card__enrolled">{!! $svg($ic['check']) !!} Enrolled</span>
                                @endif
                            </a>

                            <div class="course-card__body">
                                <h3 class="course-card__title"><a href="{{ $c->details }}">{{ $c->title }}</a></h3>

                                <ul class="course-card__meta">
                                    @if ($c->for)
                                        <li title="{{ $c->for }}">{!! $svg($ic['users']) !!}<span class="clamp-2">{{ $c->for }}</span></li>
                                    @endif
                                    @if ($c->duration)
                                        <li>{!! $svg($ic['clock']) !!}<span>{{ $c->duration }}</span></li>
                                    @endif
                                </ul>

                                @if (count($c->prices))
                                    <div class="course-card__price">
                                        {!! $svg($ic['tag']) !!}
                                        <ul>
                                            @foreach ($c->prices as $price)
                                                <li>{{ $price }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endif

                                <div class="course-card__actions">
                                    <a href="{{ $c->details }}" class="course-btn course-btn--ghost">Details</a>
                                    @if ($c->enrolled)
                                        <a href="{{ $c->details }}" class="course-btn course-btn--done">{!! $svg($ic['check']) !!} Enrolled</a>
                                    @else
                                        <a href="{{ $c->enroll }}" class="course-btn course-btn--primary">Enroll now {!! $svg($ic['arrow']) !!}</a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>

            <div class="courses-empty" id="coursesNoMatch" hidden>
                {!! $svg($ic['search']) !!}
                <h3>No courses match your search</h3>
                <p>Try another word or <button type="button" id="coursesReset">show all courses</button></p>
            </div>
        @else
            <div class="courses-empty">
                {!! $svg($ic['cap']) !!}
                <h3>No courses here yet</h3>
                <p>New batches open regularly. @if ($category) <a href="{{ route('batches') }}">See all courses</a> @else Please check back soon. @endif</p>
            </div>
        @endif
    </div>
</section>

<script>
(function () {
    var grid = document.getElementById('coursesGrid');
    if (!grid) return;
    var cols = grid.querySelectorAll('.courses-col');
    var buttons = document.querySelectorAll('.courses-filter button');
    var search = document.getElementById('coursesSearch');
    var count = document.getElementById('coursesCount');
    var none = document.getElementById('coursesNoMatch');
    var filter = 'all';

    function apply() {
        var q = search.value.trim().toLowerCase(), shown = 0;
        cols.forEach(function (col) {
            var ok = (filter === 'all' || col.getAttribute('data-type') === filter) &&
                     (!q || col.getAttribute('data-search').indexOf(q) !== -1);
            col.hidden = !ok;
            if (ok) shown++;
        });
        count.textContent = 'Showing ' + shown + ' ' + (shown === 1 ? 'course' : 'courses');
        none.hidden = shown !== 0;
    }
    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            filter = btn.getAttribute('data-filter');
            buttons.forEach(function (b) {
                b.classList.toggle('is-active', b === btn);
                b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
            });
            apply();
        });
    });
    search.addEventListener('input', apply);
    document.getElementById('coursesReset').addEventListener('click', function () {
        search.value = ''; filter = 'all';
        buttons.forEach(function (b, i) { b.classList.toggle('is-active', i === 0); b.setAttribute('aria-pressed', i === 0 ? 'true' : 'false'); });
        apply(); search.focus();
    });
})();
</script>
@endsection
