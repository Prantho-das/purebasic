@extends('layouts.register')
@section('content')
{{-- Free lecture video (/free_lectures/batch/{b}/class/{id}). Styles: site-pages.css. Player: Plyr. --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">
<link rel="stylesheet" href="https://cdn.plyr.io/3.7.8/plyr.css">

@php
    $subjectName = str_replace('_', ' ', $sheet->category);
    $chaptersUrl = url('/free_lectures/batch/' . $batch_id . '/subject/' . $subject_id . '/chapter');
    $lecturesUrl = $sheet->cp_id ? url('/free_lectures/batch/' . $batch_id . '/subject/' . $subject_id . '/chapter/' . $sheet->cp_id . '/classes') : $chaptersUrl;
    $ytId = preg_match('~^[A-Za-z0-9_-]{11}$~', (string) $sheet->youtube_video_id) ? $sheet->youtube_video_id : null;
@endphp

@include('website.partials.page_banner', [
    'title' => $sheet->title,
    'crumbs' => [['Free lectures', route('free_lecture')], [$track, url('/free_lectures/batch/' . $batch_id)], [$subjectName, $chaptersUrl]],
])

<section class="sp-section sp-soft">
    <div class="container ed-container-expand">
        <div class="sp-player">
            <div class="sp-player__frame">
                @if ($ytId)
                    <div id="player" data-plyr-provider="youtube" data-plyr-embed-id="{{ $ytId }}"></div>
                @else
                    <div class="plyr__video-embed" id="player">{!! $sheet->video !!}</div>
                @endif
                {{-- Covers YouTube's own links while the video is paused --}}
                <div class="sp-player__cover is-hidden" id="overlay" aria-hidden="true"></div>
            </div>
            <div class="sp-player__info">
                <div>
                    <span class="sp-tag">{{ $subjectName }}</span>
                    <h2 class="sp-h3">{{ $sheet->title }}</h2>
                </div>
                <div class="sp-lesson__links">
                    @if (!empty($sheet->links))<a class="sp-chip" href="{{ $sheet->links }}" target="_blank" rel="noopener">Note 1</a>@endif
                    @if (!empty($sheet->pdf))<a class="sp-chip" href="{{ $sheet->pdf }}" target="_blank" rel="noopener">Note 2</a>@endif
                    @if (!empty($sheet->v_link))<a class="sp-chip" href="{{ $sheet->v_link }}" target="_blank" rel="noopener">PDF</a>@endif
                    @if (!empty($sheet->isExam))<a class="sp-chip sp-chip--teal" href="{{ url('/batch/' . $batch_id . '/class/' . $sheet->id . '/quiz/' . $sheet->isExam) }}">Quiz</a>@endif
                </div>
            </div>
        </div>
        <div class="sp-player__back">
            <a href="{{ $lecturesUrl }}" class="sp-btn-ghost">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" style="margin-right:8px"><path d="M19 12H5"/><path d="m11 18-6-6 6-6"/></svg>
                Back to the lecture list
            </a>
        </div>
    </div>
</section>
@endsection

@section('js')
<script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
<script>
(function () {
    var cover = document.getElementById('overlay');
    var player = new Plyr('#player', {
        controls: ['play-large', 'rewind', 'play', 'fast-forward', 'progress', 'current-time', 'duration', 'mute', 'volume', 'settings', 'fullscreen'],
        settings: ['quality', 'speed'],
        youtube: { noCookie: true, rel: 0, showinfo: 0, iv_load_policy: 3, modestbranding: 1 }
    });
    // Inside Plyr's wrapper the cover sits under the controls, and a click on it still plays the video
    player.on('ready', function () { if (player.elements.wrapper) player.elements.wrapper.appendChild(cover); });
    player.on('playing', function () { cover.classList.add('is-hidden'); });
    player.on('pause', function () { cover.classList.remove('is-hidden'); });
    player.on('ended', function () { cover.classList.remove('is-hidden'); });
})();
</script>
    @include('partials.video_guard')
@endsection
