@extends('layouts.register')
@section('content')
{{-- Course details: /batch_details/{batch_id}. Styles in courses.css (cards) and course-details.css. --}}
<link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css">
<link rel="stylesheet" href="{{ asset('assets/css/courses.css') }}?v=5">
<link rel="stylesheet" href="{{ asset('assets/css/course-details.css') }}?v=3">

@php
    $b = $batchpackage;
    $related = $related ?? collect();
    $isWorkshop = $b->isWorkshop();
    $kind = $isWorkshop ? 'workshop' : 'course';
    $prices = $b->prices();
    $coverage = \App\Batchpackage::tidy($b->fild_1);
    $duration = \App\Batchpackage::tidy($b->fild_3);
    $contentLink = \App\Batchpackage::webLink($b->fild_4);
    $scheduleLink = \App\Batchpackage::webLink($b->fild_5);
    $groupLink = \App\Batchpackage::webLink($b->fild_6);   // shown to enrolled students only
    // Live classes may come from a root batch (fild_7), same as WebsiteController@liveLink
    $liveSource = ctype_digit(trim((string) $b->fild_7)) ? \App\Batchpackage::where('batch_id', (int) $b->fild_7)->value('fild_9') : $b->fild_9;
    $liveLink = \App\Batchpackage::webLink($liveSource);  // shown to enrolled students only
    $cover = $b->coverUrl();
    $mentionsNotes = stripos((string) $b->fild_2, 'note') !== false;

    // Promo video: YouTube id from an embed, watch or youtu.be address
    $videoId = null;
    if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?v=|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', (string) $b->promotion_video, $m)) {
        $videoId = $m[1];
    }

    // Lectures grouped by subject then chapter, with counts
    $curriculum = collect($lecture_group ?? [])->map(function ($chapters, $subject) {
        $chapters = collect($chapters)->map(function ($lectures, $chapter) {
            $lectures = collect($lectures);
            // Lectures have no order column, so sort by title with numbers in order ("Lecture 2" before "Lecture 10")
            $lectures = $lectures->sortBy('title', SORT_NATURAL | SORT_FLAG_CASE)->values();
            return (object) [
                'name'     => trim((string) $chapter) !== '' ? \App\Batchpackage::tidy($chapter) : 'Other lectures',
                'lectures' => $lectures,
                'free'     => $lectures->filter(function ($l) { return strtolower((string) $l->member_type) === 'free'; })->count(),
            ];
        })->values();
        return (object) [
            'name'     => trim((string) $subject) !== '' ? \App\Batchpackage::tidy($subject) : 'Lectures',
            'chapters' => $chapters,
            'count'    => $chapters->sum(function ($c) { return $c->lectures->count(); }),
        ];
    })->values();
    $lectureCount = $curriculum->sum('count') ?: (int) $totalLectures;
    $freeCount = $curriculum->sum(function ($s) { return $s->chapters->sum('free'); });
    $perChapter = 60; // lectures listed per chapter before "and N more"

    // What the course includes, only from what the course actually has
    $includes = [];
    if ($lectureCount) $includes[] = ['video', number_format($lectureCount) . ' recorded ' . \Illuminate\Support\Str::plural('lecture', $lectureCount)];
    if ($liveLink) $includes[] = ['live', 'Live classes on Zoom'];
    if ($groupLink) $includes[] = ['chat', 'WhatsApp discussion group'];
    if ($mentionsNotes) $includes[] = ['book', 'Lecture notes option'];
    if ($scheduleLink) $includes[] = ['calendar', 'Class schedule'];
    if ($contentLink) $includes[] = ['list', 'Full syllabus'];
    $includes[] = ['device', 'Learn on phone, tablet or computer'];

    $svg = function ($name) {
        $p = [
            'cap'      => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/><path d="M22 10v6"/>',
            'board'    => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/><path d="m7 10 3 3 7-7"/>',
            'users'    => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
            'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'tag'      => '<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
            'arrow'    => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
            'check'    => '<path d="M20 6 9 17l-5-5"/>',
            'video'    => '<path d="m16 13 5.2 3.5a.5.5 0 0 0 .8-.4V7.9a.5.5 0 0 0-.8-.4L16 11"/><rect x="2" y="6" width="14" height="12" rx="2"/>',
            'live'     => '<circle cx="12" cy="12" r="2"/><path d="M16.2 7.8a6 6 0 0 1 0 8.4"/><path d="M7.8 16.2a6 6 0 0 1 0-8.4"/><path d="M19.1 4.9a10 10 0 0 1 0 14.2"/><path d="M4.9 19.1a10 10 0 0 1 0-14.2"/>',
            'chat'     => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
            'book'     => '<path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/>',
            'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
            'list'     => '<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/>',
            'device'   => '<rect x="5" y="2" width="14" height="20" rx="2"/><path d="M12 18h.01"/>',
            'external' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
            'play'     => '<polygon points="6 3 20 12 6 21 6 3"/>',
            'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
            'help'     => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
            'chev'     => '<path d="m6 9 6 6 6-6"/>',
        ];
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p[$name] . '</svg>';
    };
    // Plain-text help answers: web addresses become links
    $linkify = function ($text) {
        return preg_replace('~(https?://[^\s<]+)~', '<a href="$1" target="_blank" rel="noopener">$1</a>', e($text));
    };
@endphp

{{-- 1. Page banner --}}
<section class="common-banner-main cd-banner" data-background="{{ asset('assets/images/search/breadcrumbs-bg.png') }}">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-9 col-12">
                <div class="ed-breadcrumbs__content">
                    <span class="cd-kind">{{ $isWorkshop ? 'Workshop' : 'Course' }}</span>
                    <h1 class="ed-breadcrumbs__title">{{ $b->title }}</h1>
                    <nav aria-label="Breadcrumb">
                        <ul class="ed-breadcrumbs__menu">
                            <li class="active"><a href="{{ url('/') }}">Home</a></li>
                            <li aria-hidden="true">/</li>
                            <li class="active"><a href="{{ route('batches') }}">Courses</a></li>
                            <li aria-hidden="true">/</li>
                            <li aria-current="page">Details</li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="cd-main">
    <div class="container ed-container-expand">
        <div class="cd-layout">

            {{-- 2. Promo video or a branded panel --}}
            <div class="cd-media">
                @if ($videoId)
                    <div class="cd-video">
                        <div class="plyr__video-embed" id="player">
                            <iframe src="https://www.youtube.com/embed/{{ $videoId }}?origin={{ urlencode(url('/')) }}&amp;iv_load_policy=3&amp;modestbranding=1&amp;playsinline=1&amp;showinfo=0&amp;rel=0&amp;enablejsapi=1"
                                    title="{{ $b->title }} introduction video" allowfullscreen allow="autoplay; encrypted-media; picture-in-picture"></iframe>
                        </div>
                    </div>
                @elseif ($cover)
                    <div class="cd-cover"><img src="{{ $cover }}" alt="{{ $b->title }}"></div>
                @else
                    <div class="cd-panel is-{{ $kind }}">
                        <span class="cd-panel__icon">{!! $svg($isWorkshop ? 'board' : 'cap') !!}</span>
                        <div>
                            <p class="cd-panel__eyebrow">{{ $isWorkshop ? 'Online workshop' : 'Online course' }}</p>
                            <p class="cd-panel__title">{{ $b->title }}</p>
                            @if ($coverage)<p class="cd-panel__for">For {{ $coverage }}</p>@endif
                        </div>
                    </div>
                @endif

                {{-- Quick facts --}}
                <ul class="cd-facts">
                    @if ($duration)
                        <li>{!! $svg('clock') !!}<div><span>Duration</span><strong>{{ $duration }}</strong></div></li>
                    @endif
                    @if ($lectureCount)
                        <li>{!! $svg('video') !!}<div><span>Lectures</span><strong>{{ number_format($lectureCount) }}</strong></div></li>
                    @endif
                    @if ($totalEnrolled)
                        <li>{!! $svg('users') !!}<div><span>Students</span><strong>{{ number_format($totalEnrolled) }} enrolled</strong></div></li>
                    @endif
                    <li>{!! $svg('device') !!}<div><span>Format</span><strong>100% online</strong></div></li>
                </ul>
            </div>

            {{-- 3. Enrol card (sticky on desktop, right after the video on phones) --}}
            <aside class="cd-aside" aria-label="Enrolment">
                <div class="cd-enroll">
                    <p class="cd-enroll__label">Course fee</p>
                    @if (count($prices))
                        <ul class="cd-prices">
                            @foreach ($prices as $price)
                                <li>{!! $svg('tag') !!}<span>{{ $price }}</span></li>
                            @endforeach
                        </ul>
                    @else
                        <p class="cd-prices-none">Contact us for the fee</p>
                    @endif

                    @if ($enrolled)
                        <div class="cd-enrolled">{!! $svg('check') !!}<div><strong>You're enrolled</strong><span>Your classes and group are below.</span></div></div>
                        @if ($liveLink)
                            <a href="{{ route('liveLink', $b->batch_id) }}" class="course-btn course-btn--primary cd-btn" target="_blank" rel="noopener">{!! $svg('live') !!} Join live class</a>
                        @endif
                        @if ($groupLink)
                            <a href="{{ route('discussionLink', $b->batch_id) }}" class="course-btn course-btn--ghost cd-btn" target="_blank" rel="noopener">{!! $svg('chat') !!} WhatsApp group</a>
                        @endif
                    @else
                        <a href="{{ $b->enrollUrl() }}" class="course-btn course-btn--primary cd-btn cd-btn--big">Enroll now {!! $svg('arrow') !!}</a>
                        <p class="cd-enroll__note">You'll need a free student account. Log in or register, then complete the enrolment.</p>
                    @endif

                    <ul class="cd-includes">
                        @foreach ($includes as $inc)
                            <li>{!! $svg($inc[0]) !!}<span>{{ $inc[1] }}</span></li>
                        @endforeach
                    </ul>

                    <a href="{{ route('contact') }}" class="cd-help">{!! $svg('help') !!} Questions about this {{ $kind }}? <span>Contact us</span></a>
                </div>
            </aside>

            {{-- 4. Details --}}
            <div class="cd-body">

                <section class="cd-block" aria-labelledby="cd-about">
                    <h2 id="cd-about" class="cd-h2">About this {{ $kind }}</h2>
                    <div class="cd-about-grid">
                        @if ($coverage)
                            <div class="cd-about-item">
                                <span class="cd-about-item__icon">{!! $svg('users') !!}</span>
                                <div><h3>Who it's for</h3><p>{{ $coverage }}</p></div>
                            </div>
                        @endif
                        @if ($duration)
                            <div class="cd-about-item">
                                <span class="cd-about-item__icon">{!! $svg('clock') !!}</span>
                                <div><h3>How long</h3><p>{{ $duration }} of access{{ $liveLink ? ', with live classes on Zoom' : '' }}</p></div>
                            </div>
                        @endif
                    </div>

                    @if ($contentLink || $scheduleLink)
                        <div class="cd-docs">
                            @if ($contentLink)
                                <a href="{{ $contentLink }}" target="_blank" rel="noopener" class="cd-doc">
                                    <span class="cd-doc__icon">{!! $svg('list') !!}</span>
                                    <span><strong>Course content</strong><small>Full list of topics</small></span>
                                    {!! $svg('external') !!}
                                </a>
                            @endif
                            @if ($scheduleLink)
                                <a href="{{ $scheduleLink }}" target="_blank" rel="noopener" class="cd-doc">
                                    <span class="cd-doc__icon">{!! $svg('calendar') !!}</span>
                                    <span><strong>Class schedule</strong><small>Dates and topics by week</small></span>
                                    {!! $svg('external') !!}
                                </a>
                            @endif
                        </div>
                    @endif
                </section>

                @if ($curriculum->isNotEmpty())
                    <section class="cd-block" aria-labelledby="cd-curriculum">
                        <div class="cd-block__head">
                            <h2 id="cd-curriculum" class="cd-h2">Lectures</h2>
                            <p>{{ number_format($lectureCount) }} {{ \Illuminate\Support\Str::plural('lecture', $lectureCount) }}@if ($freeCount) · {{ $freeCount }} free to watch @endif</p>
                        </div>
                        @foreach ($curriculum as $subject)
                            @if ($curriculum->count() > 1)
                                <h3 class="cd-subject">{{ $subject->name }} <span>{{ $subject->count }}</span></h3>
                            @endif
                            <div class="cd-chapters">
                                @foreach ($subject->chapters as $ci => $chapter)
                                    <details class="cd-chapter" @if ($loop->parent->first && $loop->first) open @endif>
                                        <summary>
                                            <span class="cd-chapter__name">{{ $chapter->name }}</span>
                                            <span class="cd-chapter__meta">
                                                @if ($chapter->free)<span class="cd-free">{{ $chapter->free }} free</span>@endif
                                                {{ $chapter->lectures->count() }} {{ \Illuminate\Support\Str::plural('lecture', $chapter->lectures->count()) }}
                                            </span>
                                            {!! $svg('chev') !!}
                                        </summary>
                                        <ol class="cd-lectures">
                                            @foreach ($chapter->lectures->take($perChapter) as $lecture)
                                                @php $free = strtolower((string) $lecture->member_type) === 'free'; @endphp
                                                <li>
                                                    {!! $svg($free ? 'play' : 'lock') !!}
                                                    <span>{{ \App\Batchpackage::tidy($lecture->title) }}</span>
                                                    @if ($free)<span class="cd-free">Free</span>@endif
                                                </li>
                                            @endforeach
                                            @if ($chapter->lectures->count() > $perChapter)
                                                <li class="cd-more">and {{ $chapter->lectures->count() - $perChapter }} more lectures</li>
                                            @endif
                                        </ol>
                                    </details>
                                @endforeach
                            </div>
                        @endforeach
                    </section>
                @endif

                @unless ($enrolled)
                <section class="cd-block" aria-labelledby="cd-steps">
                    <h2 id="cd-steps" class="cd-h2">How to join</h2>
                    <ol class="cd-steps">
                        <li><span>1</span><div><h3>Create your account</h3><p>Register as a student, or log in if you already have an account.</p></div></li>
                        <li><span>2</span><div><h3>Enroll and pay</h3><p>Press <strong>Enroll now</strong>{{ count($prices) > 1 ? ', choose your fee option' : '' }} and complete the payment.</p></div></li>
                        <li><span>3</span><div><h3>Start learning</h3><p>Once your payment is approved, the {{ $kind }} opens in your student profile.</p></div></li>
                    </ol>
                </section>
                @endunless

                @if ($helpData->count())
                    <section class="cd-block" aria-labelledby="cd-faq">
                        <h2 id="cd-faq" class="cd-h2">Questions and answers</h2>
                        <div class="cd-chapters">
                            @foreach ($helpData as $help)
                                <details class="cd-chapter cd-faq">
                                    <summary><span class="cd-chapter__name">{{ $help->title }}</span>{!! $svg('chev') !!}</summary>
                                    <div class="cd-faq__answer">{!! \App\Support\RichText::isHtml($help->details) ? \App\Support\RichText::show($help->details) : nl2br($linkify($help->details)) !!}</div>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- 5. Related courses --}}
@if ($related->isNotEmpty())
    <section class="courses-list cd-related">
        <div class="container ed-container-expand">
            <div class="cd-related__head">
                <h2 class="courses-h2">You may also <span class="courses-mark">like</span></h2>
                <a href="{{ route('batches') }}" class="course-btn course-btn--ghost">See all courses {!! $svg('arrow') !!}</a>
            </div>
            <div class="row courses-grid">
                @foreach ($related as $c)
                    <div class="col-xl-4 col-md-6 col-12">
                        @include('website.partials.course_card', ['c' => $c])
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Phones: keep the enrol button in reach --}}
@unless ($enrolled)
    <div class="cd-mobilebar" id="cdMobilebar">
        <div><small>Course fee</small><strong>{{ count($prices) > 1 ? 'From ' . trim(preg_replace('/\(.*?\)/', '', $prices[0])) : ($prices[0] ?? 'Contact us') }}</strong></div>
        <a href="{{ $b->enrollUrl() }}" class="course-btn course-btn--primary">Enroll now</a>
    </div>
@endunless
@endsection

@section('js')
    <script>
        // Phones: show the enrol bar once the enrol card has scrolled out of view
        (function () {
            var bar = document.getElementById('cdMobilebar'), card = document.querySelector('.cd-enroll');
            if (!bar || !card || !('IntersectionObserver' in window)) return;
            new IntersectionObserver(function (entries) {
                var e = entries[0];
                bar.classList.toggle('is-shown', !e.isIntersecting && e.boundingClientRect.top < 0);
            }).observe(card);
        })();
    </script>
    @if ($videoId)
        <script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
        <script>
            new Plyr('#player', {
                controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'settings', 'fullscreen'],
                settings: ['quality', 'speed'],
                youtube: { noCookie: false, rel: 0, showinfo: 0, iv_load_policy: 3, modestbranding: 1 }
            });
        </script>
    @endif
@endsection
