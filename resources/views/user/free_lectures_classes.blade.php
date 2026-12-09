@extends('layouts.register')
@section('content')
{{-- Free lectures, step 3: lectures of a chapter (/free_lectures/batch/{b}/subject/{s}/chapter/{c}/classes). Styles: site-pages.css
     Bookmarks and watch history are kept in the browser (localStorage "videoBookmark" / "watchHistory"), as before. --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=5">

@php
    $subjectName = str_replace('_', ' ', $subject->name);
    $chapterName = $chapter->name ?? optional(optional($info->first())->chapter)->name ?? 'Lectures';
    if (substr($chapterName, 0, 4) == 'Week' && $startsFrom != 'null') {
        $from = (int) $startsFrom;
        $week = (int) substr($chapterName, 5);
        $chapterName = 'Week ' . ($week >= $from ? $week + 1 - $from : 20 + $week - $from);
    }
    $chaptersUrl = url('/free_lectures/batch/' . $batch_id . '/subject/' . $subject_id . '/chapter');
@endphp

@include('website.partials.page_banner', [
    'title' => $chapterName,
    'crumbs' => [['Free lectures', route('free_lecture')], [$track, url('/free_lectures/batch/' . $batch_id)], [$subjectName, $chaptersUrl]],
])

<section class="sp-section">
    <div class="container ed-container-expand">
        @include('website.partials.page_heading', [
            'eyebrow' => 'Step 3 of 3',
            'heading' => $subjectName . ': ' . $chapterName,
            'text'    => 'Play a lecture, open its notes, or star it to find it again later.',
        ])

        @if ($info->count())
            <ol class="sp-lessons">
                @foreach ($info as $key => $data)
                    @php
                        $dataInfo = ['title' => $data->title, 'batchId' => $batch_id, 'classId' => $data->id];
                        if (!empty($data->links)) $dataInfo['note1'] = 'note1';
                        if (!empty($data->pdf)) $dataInfo['note2'] = 'note2';
                        if (!empty($data->v_link)) $dataInfo['pdf'] = 'pdf';
                        $hasVideo = !empty($data->video) || !empty($data->youtube_video_id);
                        $videoUrl = url('/free_lectures/batch/' . $batch_id . '/class/' . $data->id);
                    @endphp
                    <li class="sp-lesson">
                        <span class="sp-lesson__num" aria-hidden="true">{{ $key + 1 }}</span>
                        <div class="sp-lesson__main">
                            @if ($hasVideo)
                                <a class="sp-lesson__title" href="{{ $videoUrl }}" data-watch='@json($dataInfo)'>{{ $data->title }}</a>
                            @else
                                <span class="sp-lesson__title">{{ $data->title }}</span>
                            @endif
                            <div class="sp-lesson__links">
                                @if (!empty($data->links))<a class="sp-chip" href="{{ $data->links }}" target="_blank" rel="noopener">Note 1</a>@endif
                                @if (!empty($data->pdf))<a class="sp-chip" href="{{ $data->pdf }}" target="_blank" rel="noopener">Note 2</a>@endif
                                @if (!empty($data->v_link))<a class="sp-chip" href="{{ $data->v_link }}" target="_blank" rel="noopener">PDF</a>@endif
                                @if (!empty($data->isExam))<a class="sp-chip sp-chip--teal" href="{{ url('/batch/' . $batch_id . '/class/' . $data->id . '/quiz/' . $data->isExam) }}">Quiz</a>@endif
                            </div>
                        </div>
                        <button type="button" class="sp-star" data-bookmark='@json($dataInfo)' aria-pressed="false" aria-label="Star {{ $data->title }}">
                            <svg viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/></svg>
                        </button>
                        @if ($hasVideo)
                            <a class="sp-play" href="{{ $videoUrl }}" data-watch='@json($dataInfo)' aria-label="Watch {{ $data->title }}">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M8 5.5v13l11-6.5z"/></svg>
                                <span>Watch</span>
                            </a>
                        @endif
                    </li>
                @endforeach
            </ol>
        @else
            <div class="sp-empty">
                <h3>No free lectures in this chapter yet</h3>
                <p><a href="{{ $chaptersUrl }}">Choose another chapter</a>, or <a href="{{ url('/batches') }}">join a course</a> for the full set.</p>
            </div>
        @endif
    </div>
</section>

<script>
(function () {
    function read(key) { try { return JSON.parse(localStorage.getItem(key) || '[]') || []; } catch (e) { return []; } }
    function write(key, list) { try { localStorage.setItem(key, JSON.stringify(list)); } catch (e) {} }

    var saved = read('videoBookmark');
    document.querySelectorAll('[data-bookmark]').forEach(function (btn) {
        var info = JSON.parse(btn.getAttribute('data-bookmark'));
        var set = function (on) {
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            btn.setAttribute('aria-label', (on ? 'Remove star from ' : 'Star ') + info.title);
        };
        set(saved.some(function (b) { return b.classId == info.classId; }));
        btn.addEventListener('click', function () {
            var list = read('videoBookmark');
            var on = btn.getAttribute('aria-pressed') !== 'true';
            list = list.filter(function (b) { return b.classId != info.classId; });
            if (on) list.unshift(info);
            write('videoBookmark', list);
            set(on);
        });
    });

    // Watch history: newest first, each lecture once
    document.querySelectorAll('[data-watch]').forEach(function (a) {
        a.addEventListener('click', function () {
            var info = JSON.parse(a.getAttribute('data-watch'));
            var list = read('watchHistory');
            if (!list.some(function (b) { return b.classId == info.classId; })) { list.unshift(info); write('watchHistory', list); }
        });
    });
})();
</script>
@endsection
