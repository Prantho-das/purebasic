@extends('layouts.register')
@section('content')
{{-- Help & tutorials (/help). Text: Admin → CMS → Pages → Help & tutorials. Videos and questions: Admin → Help. --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">

@php
    // YouTube id from youtu.be/ID, watch?v=ID, embed/ID or shorts/ID
    $ytId = function ($url) {
        return preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})~', (string) $url, $m) ? $m[1] : null;
    };
    $videos = $tutorials->map(function ($t) use ($ytId) {
        return (object) ['title' => $t->title, 'id' => $ytId($t->details), 'url' => trim((string) $t->details)];
    })->filter(function ($v) { return $v->id || preg_match('~^https://~i', $v->url); });
    $showFaq = $page['faq']['_visible'] && $faqs->count();
@endphp

@include('website.partials.page_banner', ['title' => $page['banner']['title'] ?: 'Help & tutorials'])

<section class="sp-section">
    <div class="container ed-container-expand">
        @include('website.partials.page_heading', $page['intro'])

        @if ($videos->count())
            <div class="sp-videos">
                @foreach ($videos as $video)
                    <article class="sp-video">
                        <div class="sp-video__frame">
                            @if ($video->id)
                                <button type="button" class="sp-video__play" data-yt="{{ $video->id }}" aria-label="Play video: {{ $video->title }}">
                                    <img src="https://i.ytimg.com/vi/{{ $video->id }}/hqdefault.jpg" alt="" loading="lazy">
                                    <span class="sp-video__btn" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg></span>
                                </button>
                            @else
                                <iframe src="{{ $video->url }}" title="{{ $video->title }}" loading="lazy" allowfullscreen></iframe>
                            @endif
                        </div>
                        <h3 class="sp-video__title">{{ $video->title }}</h3>
                    </article>
                @endforeach
            </div>
        @else
            <div class="sp-empty">
                <h3>Tutorials coming soon</h3>
                <p>We’re recording short how-to videos. Meanwhile, the questions below or our team can help.</p>
            </div>
        @endif

        @if ($showFaq)
            <div class="sp-faq-wrap">
                <h2 class="sp-h3">{{ $page['faq']['heading'] ?: 'Common questions' }}</h2>
                <div class="sp-faq">
                    @foreach ($faqs as $faq)
                        <details class="sp-faq__item" @if ($loop->first) open @endif>
                            <summary>{{ $faq->title }}
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg>
                            </summary>
                            <div class="sp-faq__body">{!! \App\Support\RichText::show($faq->details) !!}</div>
                        </details>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="sp-after">
            @include('website.partials.page_callout', ['c' => $page['callout']])
        </div>
    </div>
</section>

<script>
// Load the YouTube player only when a video is clicked
document.querySelectorAll('.sp-video__play').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var f = document.createElement('iframe');
        f.src = 'https://www.youtube-nocookie.com/embed/' + btn.getAttribute('data-yt') + '?autoplay=1&rel=0&modestbranding=1';
        f.title = btn.getAttribute('aria-label').replace('Play video: ', '');
        f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
        f.allowFullscreen = true;
        btn.replaceWith(f);
    });
});
</script>
@endsection
