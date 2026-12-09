@extends('layouts.register')
@section('content')
{{-- Lectures of one chapter, for logged-in students (/my/class/{chapter id}). Styles: site-pages.css
     Lectures open through a course the student is enrolled in, or the free tracks; the rest are locked. --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=5">

@php
    $access = $access ?? [];
    $chapter = $chapter ?? null;
    $subject = $chapter ? \App\Category::find($chapter->cat_id) : null;
    $subjectName = $subject ? str_replace('_', ' ', $subject->name) : optional(collect($info)->first())->category;
    $title = $chapter->name ?? 'Lectures';
    $open = collect($info)->filter(function ($l) use ($access) { return isset($access[$l->id]); })->count();
    $crumbs = $subject ? [[str_replace('_', ' ', $subject->name), url('/my/chapter/' . $subject->id)]] : [];
@endphp

@include('website.partials.page_banner', ['title' => $title, 'crumbs' => $crumbs])

<section class="sp-section">
    <div class="container ed-container-expand">
        @include('website.partials.page_heading', [
            'eyebrow' => $subjectName ? str_replace('_', ' ', $subjectName) : 'My classes',
            'heading' => $title,
            'text'    => count($info)
                ? count($info) . ' ' . \Illuminate\Support\Str::plural('lecture', count($info)) . ' in this chapter' . ($open < count($info) ? ', ' . $open . ' open to you.' : '.')
                : null,
        ])

        @if (count($info))
            <ol class="sp-lessons">
                @foreach ($info as $key => $data)
                    @php
                        $a = $access[$data->id] ?? null;
                        $hasVideo = !empty($data->video) || !empty($data->youtube_video_id);
                        $base = $a ? ($a['free'] ? '/free_lectures/batch/' : '/batch/') . $a['batch'] . '/class/' . $data->id : null;
                        // Enrolled courses go through the note routes (they check the enrolment); free lectures link directly
                        $notes = [];
                        if ($a) {
                            if (!empty($data->links))  $notes['Note 1'] = $a['free'] ? $data->links  : url($base . '/note1');
                            if (!empty($data->pdf))    $notes['Note 2'] = $a['free'] ? $data->pdf    : url($base . '/note2');
                            if (!empty($data->v_link)) $notes['PDF']    = $a['free'] ? $data->v_link : url($base . '/pdf');
                        }
                    @endphp
                    <li class="sp-lesson {{ $a ? '' : 'is-locked' }}">
                        <span class="sp-lesson__num" aria-hidden="true">{{ $key + 1 }}</span>
                        <div class="sp-lesson__main">
                            @if ($a && $hasVideo)
                                <a class="sp-lesson__title" href="{{ url($base) }}">{{ $data->title }}</a>
                            @else
                                <span class="sp-lesson__title">{{ $data->title }}</span>
                            @endif
                            <div class="sp-lesson__links">
                                @if ($a && $data->member_type === 'free')<span class="sp-meta sp-meta--free">Free</span>@endif
                                @foreach ($notes as $label => $href)
                                    <a class="sp-chip" href="{{ $href }}" target="_blank" rel="noopener">{{ $label }}</a>
                                @endforeach
                                @if ($a && !empty($data->isExam))
                                    <a class="sp-chip sp-chip--teal" href="{{ url('/batch/' . $a['batch'] . '/class/' . $data->id . '/quiz/' . $data->isExam) }}">Quiz</a>
                                @endif
                                @if (!$a)<span class="sp-meta">Enrol in a course to unlock</span>@endif
                            </div>
                        </div>
                        @if ($a && $hasVideo)
                            <a class="sp-play" href="{{ url($base) }}" aria-label="Watch {{ $data->title }}">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M8 5.5v13l11-6.5z"/></svg>
                                <span>Watch</span>
                            </a>
                        @elseif (!$a)
                            <span class="sp-lock" aria-label="Locked">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ol>
            @if ($open < count($info))
                <p class="sp-note">Locked lectures are part of our paid courses. <a href="{{ url('/batches') }}">See the courses</a> to unlock them.</p>
            @endif
        @else
            <div class="sp-empty">
                <h3>No lectures here yet</h3>
                <p>This chapter has no lectures yet. @if ($subject)<a href="{{ url('/my/chapter/' . $subject->id) }}">Choose another chapter</a>.@endif</p>
            </div>
        @endif
    </div>
</section>
@endsection
