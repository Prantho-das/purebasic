@extends('layouts.register')
@section('content')
{{-- About us. Content is edited in Admin → CMS → Pages; styles in about-us.css. --}}
<link rel="stylesheet" href="{{ asset('assets/css/about-us.css') }}?v=6">

@php
    $banner = $page['banner']; $intro = $page['intro']; $why = $page['why'];
    $founder = $page['founder']; $mentorSec = $page['mentors']; $reviewSec = $page['reviews']; $cta = $page['cta'];

    // Photo if the file exists and is a real image (>= 100px), otherwise the shared placeholder.
    $photo = function ($dirs, $file) {
        foreach ((array) $dirs as $dir) {
            $path = $file ? $dir . '/' . $file : null;
            $size = $path && is_file(public_path($path)) ? @getimagesize(public_path($path)) : false;
            if ($size && $size[0] >= 100 && $size[1] >= 100) return asset($path);
        }
        return asset('assets/images/placeholder.svg');
    };
    // Site-relative links ("/batches") get the site's base URL; full URLs are kept.
    $link = function ($href, $fallback = '#') {
        $href = trim((string) $href);
        if ($href === '') return $fallback;
        return \Illuminate\Support\Str::startsWith($href, '/') ? url($href) : $href;
    };
    // Heading with one word in a cyan box (escaped first, so admin text can't inject HTML).
    $highlight = function ($text, $word) {
        $safe = e($text);
        $word = trim((string) $word);
        if ($word === '' || stripos($text, $word) === false) return $safe;
        return preg_replace('/' . preg_quote(e($word), '/') . '/i', '<span class="about-mark">$0</span>', $safe, 1);
    };
    $svg = function ($paths) {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths . '</svg>';
    };
    $ic = [
        'cap'    => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/><path d="M22 10v6"/>',
        'check'  => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="m9 14 2 2 4-4"/>',
        'tooth'  => '<path d="M7 3c-2.2 0-4 1.8-4 4.2 0 2.6 1.3 4 1.8 6.3.5 2.4.6 7.5 2.7 7.5 1.9 0 1.7-4.6 3.5-4.6s1.6 4.6 3.5 4.6c2.1 0 2.2-5.1 2.7-7.5.5-2.3 1.8-3.7 1.8-6.3C19 4.8 17.2 3 15 3c-1.6 0-2.4.9-4 .9S8.6 3 7 3Z"/>',
        'book'   => '<path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/>',
        'video'  => '<path d="m16 13 5.2 3.5a.5.5 0 0 0 .8-.4V7.9a.5.5 0 0 0-.8-.4L16 11"/><rect x="2" y="6" width="14" height="12" rx="2"/>',
        'users'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'layers' => '<path d="m12 2 10 5-10 5L2 7l10-5Z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/>',
        'door'   => '<path d="M13 4h3a2 2 0 0 1 2 2v14"/><path d="M2 20h3"/><path d="M13 20h9"/><path d="M10 12v.01"/><path d="M13 4.56v16.88a.5.5 0 0 1-.68.47L5 19V5.98a1 1 0 0 1 .76-.97l6.62-1.66a.5.5 0 0 1 .62.49Z"/>',
        'award'  => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
    ];
    $cards = array_values(array_filter((array) $why['cards'], function ($c) { return trim($c['title'] ?? '') !== ''; }));
    $founderPhoto = !empty($founder['photo']) && is_file(storage_path('app/public/' . $founder['photo'])) ? asset('storage/' . $founder['photo']) : null;
    $credentials = (array) $founder['credentials'];
    $founderCv = !empty($founder['cv']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($founder['cv']) ? asset('storage/' . $founder['cv']) : null;
@endphp

{{-- 1. Page banner: same as the site's other inner pages --}}
<section class="common-banner-main about-page-banner" data-background="{{ asset('assets/images/search/breadcrumbs-bg.png') }}">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-12">
                <div class="ed-breadcrumbs__content">
                    <h1 class="ed-breadcrumbs__title">{{ $banner['title'] ?: 'About us' }}</h1>
                    <nav aria-label="Breadcrumb">
                        <ul class="ed-breadcrumbs__menu">
                            <li class="active"><a href="{{ url('/') }}">Home</a></li>
                            <li aria-hidden="true">/</li>
                            <li aria-current="page">{{ $banner['title'] ?: 'About us' }}</li>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 2. Who we are + live figures --}}
<section class="about-intro">
    <div class="container ed-container-expand">
        <div class="row align-items-center">
            <div class="{{ $intro['show_figures'] ? 'col-lg-6' : 'col-lg-8' }}">
                @if ($intro['eyebrow'])
                    <div class="section-title-space about-sub"><div class="section-sub-title"><h6>{{ $intro['eyebrow'] }}</h6></div></div>
                @endif
                @if ($intro['heading'])
                    <h2 class="about-h2">{!! $highlight($intro['heading'], $intro['highlight']) !!}</h2>
                @endif
                @if ($intro['text'])
                    <p class="about-lead">{!! nl2br(e($intro['text'])) !!}</p>
                @endif
                @if (count((array) $intro['points']))
                    <ul class="about-points">
                        @foreach ((array) $intro['points'] as $point)
                            <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ $point }}</li>
                        @endforeach
                    </ul>
                @endif
                <div class="about-btns">
                    <a href="{{ route('batches') }}" class="common-btn-design">Explore courses
                        <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                    </a>
                    <a href="{{ route('contact') }}" class="about-btn-outline">Contact us</a>
                </div>
            </div>
            @if ($intro['show_figures'])
                <div class="col-lg-6">
                    <div class="about-figures" aria-label="In numbers">
                        <div class="about-figure">
                            <span class="about-figure-icon">{!! $svg($ic['users']) !!}</span>
                            <strong>{{ number_format($stats['enrolments']) }}+</strong>
                            <span>Course enrolments</span>
                        </div>
                        <div class="about-figure">
                            <span class="about-figure-icon">{!! $svg($ic['layers']) !!}</span>
                            <strong>{{ $stats['courses'] }}+</strong>
                            <span>Courses &amp; workshops run</span>
                        </div>
                        <div class="about-figure">
                            <span class="about-figure-icon">{!! $svg($ic['door']) !!}</span>
                            <strong>{{ $stats['open'] }}</strong>
                            <span>Courses open now</span>
                        </div>
                        <div class="about-figure">
                            <span class="about-figure-icon">{!! $svg($ic['award']) !!}</span>
                            <strong>{{ $stats['mentors'] }}</strong>
                            <span>Expert mentors</span>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

{{-- 3. Why choose us --}}
@if ($why['_visible'] && count($cards))
    <section class="about-why" data-background="{{ asset('assets/images/home/course-bg.png') }}">
        <div class="container ed-container-expand">
            <div class="row align-items-center section-title-space">
                <div class="col-md-6"><div class="section-sub-title"><h6>{{ $why['eyebrow'] }}</h6></div></div>
                <div class="col-md-6"><div class="section_title"><h1>{{ $why['heading'] }}</h1></div></div>
            </div>
            <div class="row justify-content-center">
                @foreach ($cards as $i => $f)
                    <div class="col-sm-6 col-lg-3 d-flex">
                        <div class="about-feature">
                            <span class="about-feature-num">{{ sprintf('%02d', $i + 1) }}</span>
                            <span class="about-feature-icon">{!! $svg($ic[$f['icon']] ?? $ic['check']) !!}</span>
                            <h3>{{ $f['title'] }}</h3>
                            @if (!empty($f['text']))<p>{{ $f['text'] }}</p>@endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- 4. Founder --}}
@if ($founder['_visible'])
    <section class="about-founder">
        <div class="container ed-container-expand">
            <div class="row align-items-center section-title-space">
                <div class="col-md-6"><div class="section-sub-title"><h6>{{ $founder['eyebrow'] }}</h6></div></div>
                <div class="col-md-6"><div class="section_title"><h1>{{ $founder['heading'] }}</h1></div></div>
            </div>

            @if ($founderPhoto)
                {{-- With a photo: portrait on the left, story and qualifications on the right --}}
                <div class="row align-items-center">
                    <div class="col-lg-5">
                        <figure class="about-portrait">
                            <div class="about-portrait-frame">
                                <img src="{{ $founderPhoto }}" alt="{{ $founder['name'] }}" loading="lazy">
                            </div>
                            @if ($founder['reg_no'])
                                <span class="about-portrait-chip">{!! $svg($ic['award']) !!} {{ $founder['reg_no'] }}</span>
                            @endif
                            <figcaption class="about-portrait-name">
                                <strong>{{ $founder['name'] }}</strong>
                                <span>{{ $founder['role'] }}</span>
                            </figcaption>
                        </figure>
                    </div>
                    <div class="col-lg-7">
                        <div class="about-founder-story">
                            @if ($founder['text'])<p class="about-lead">{!! nl2br(e($founder['text'])) !!}</p>@endif
                            @if (count($credentials))
                                <ul class="about-cred-grid">
                                    @foreach ($credentials as $c)
                                        <li>{{ $c }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($founderCv)
                                <a href="{{ $founderCv }}" class="about-cv-btn" target="_blank" rel="noopener">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M12 11v6"/><path d="m9 14 3 3 3-3"/></svg>
                                    {{ $founder['cv_label'] ?: 'Download full CV (PDF)' }}
                                </a>
                            @endif
                            @if ($founder['show_quote'] && $founderQuote)
                                <figure class="about-quote">
                                    <img src="{{ asset('assets/images/icons/quote.svg') }}" alt="" class="about-quote-mark">
                                    <blockquote>{{ $founderQuote['text'] }}</blockquote>
                                    <figcaption><strong>{{ $founderQuote['name'] }}</strong><span>Pure Basic student</span></figcaption>
                                </figure>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                {{-- No photo yet: profile card on the left --}}
                <div class="row">
                    <div class="col-lg-5 d-flex">
                        <div class="about-profile">
                            <div class="about-profile-head">
                                <span class="about-profile-badge">{!! $svg($ic['award']) !!}</span>
                                <div>
                                    <h3>{{ $founder['name'] }}</h3>
                                    <p>{{ $founder['role'] }}</p>
                                </div>
                            </div>
                            @if (count($credentials))
                                <ul class="about-creds">
                                    @foreach ($credentials as $c)
                                        <li>{{ $c }}</li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($founder['reg_no'])<div class="about-profile-foot">{{ $founder['reg_no'] }}</div>@endif
                            @if ($founderCv)
                                <a href="{{ $founderCv }}" class="about-cv-btn" target="_blank" rel="noopener">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M12 11v6"/><path d="m9 14 3 3 3-3"/></svg>
                                    {{ $founder['cv_label'] ?: 'Download full CV (PDF)' }}
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-7 d-flex">
                        <div class="about-founder-body">
                            @if ($founder['text'])<p class="about-lead">{!! nl2br(e($founder['text'])) !!}</p>@endif
                            @if ($founder['show_quote'] && $founderQuote)
                                <figure class="about-quote">
                                    <img src="{{ asset('assets/images/icons/quote.svg') }}" alt="" class="about-quote-mark">
                                    <blockquote>{{ $founderQuote['text'] }}</blockquote>
                                    <figcaption><strong>{{ $founderQuote['name'] }}</strong><span>Pure Basic student</span></figcaption>
                                </figure>
                            @endif
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endif

{{-- 5. Mentors --}}
@if ($mentorSec['_visible'] && $mentors->count())
    <section class="about-mentors">
        <div class="container ed-container-expand">
            <div class="row align-items-center section-title-space">
                <div class="col-md-6"><div class="section-sub-title"><h6>{{ $mentorSec['eyebrow'] }}</h6></div></div>
                <div class="col-md-6"><div class="section_title"><h1>{{ $mentorSec['heading'] }}</h1></div></div>
            </div>
            <div class="row justify-content-center">
                @foreach ($mentors->take(max(1, (int) $mentorSec['count'])) as $mentor)
                    <div class="col-sm-6 col-lg-4 d-flex">
                        <article class="about-mentor">
                            <div class="about-mentor-photo">
                                <img src="{{ $photo('uploads/mentor', $mentor->image) }}" alt="{{ $mentor->name }}" loading="lazy">
                            </div>
                            <div class="about-mentor-body">
                                <h3>{{ $mentor->name }}</h3>
                                <div class="pb-rich">{!! \App\Support\RichText::show($mentor->designation) !!}</div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
            <div class="text-center mt-2">
                <a href="{{ route('mentors') }}" class="common-btn-design">See all mentors
                    <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                </a>
            </div>
        </div>
    </section>
@endif

{{-- 6. Reviews: the homepage testimonial slider --}}
@if ($reviewSec['_visible'] && $review->count())
    <section class="testimonial-main about-reviews">
        <div class="container ed-container-expand">
            <div class="row align-items-center section-title-space">
                <div class="col-md-6"><div class="section-sub-title"><h6>{{ $reviewSec['eyebrow'] }}</h6></div></div>
                <div class="col-md-6"><div class="section_title"><h1>{{ $reviewSec['heading'] }}</h1></div></div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="testimonial-slider-wrapper">
                        <div class="swiper testimonial-slider">
                            <div class="swiper-wrapper">
                                @foreach ($review as $item)
                                    <div class="swiper-slide">
                                        <div class="single-slide">
                                            <div class="commentor">
                                                <div class="icon">
                                                    <img src="{{ $photo(['uploads/review', 'uploads/problem', 'storage'], $item->photo) }}" alt="">
                                                </div>
                                                <div class="details">
                                                    <div class="name">{{ \Illuminate\Support\Str::title(mb_strtolower(trim($item->name))) }}</div>
                                                    <div class="desig">Pure Basic student</div>
                                                </div>
                                            </div>
                                            <div class="comments">“{{ trim($item->review) }}”</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="swiper-button-prev" aria-label="Previous review"><i class="fa fa-arrow-left"></i></div>
                            <div class="swiper-button-next" aria-label="Next review"><i class="fa fa-arrow-right"></i></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif

{{-- 7. Call to action --}}
@if ($cta['_visible'])
    <section class="about-cta-wrap {{ $reviewSec['_visible'] && $review->count() ? '' : 'about-cta-wrap-gap' }}">
        <div class="container ed-container-expand">
            <div class="about-cta">
                <div>
                    @if ($cta['heading'])<h2>{{ $cta['heading'] }}</h2>@endif
                    @if ($cta['text'])<p>{{ $cta['text'] }}</p>@endif
                </div>
                <div class="about-btns">
                    @if ($cta['primary_text'])
                        <a href="{{ $link($cta['primary_link'], route('student.register')) }}" class="about-btn-white">{{ $cta['primary_text'] }}</a>
                    @endif
                    @if ($cta['secondary_text'])
                        <a href="{{ $link($cta['secondary_link'], route('batches')) }}" class="about-btn-outline about-btn-outline-light">{{ $cta['secondary_text'] }}</a>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endif
@endsection
