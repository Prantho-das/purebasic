@extends('course_docs._layout')
{{-- Course content page: an optional Google Drive file/folder for the whole course, then sections
     (text, topic list, link — usually a Google Drive file or folder). --}}
@php
    $Docs = \App\Services\Admin\CourseDocuments::class;
    $sub = $items->count() ? $items->count() . ' ' . str_plural('section', $items->count()) : null;
@endphp

@if($sub)
    @section('sub'){{ $sub }}@endsection
@endif

@section('css')
    .toc { background: var(--surface); border: 1px solid var(--border); border-radius: 12px; padding: 14px 22px; margin-bottom: 20px; }
    .toc strong { color: var(--text); font-size: 14px; }
    .toc ol { margin: 6px 0 0; padding-left: 20px; columns: 2; column-gap: 32px; }
    .toc li { margin: 2px 0; break-inside: avoid; }
    @media (max-width: 640px) { .toc ol { columns: 1; } }
    .sec__title { margin: 0 0 10px; font-size: 18px; font-weight: 700; color: var(--primary); }
    .sec__topics { margin: 10px 0 0; padding-left: 20px; color: var(--text); }
    @media (min-width: 700px) { .sec__topics--cols { columns: 2; column-gap: 36px; } }
    .sec__topics li { break-inside: avoid; }
    .sec__link { margin-top: 14px; }
@endsection

@section('body')
    @if($doc->drive_url)
        @include('course_docs._drive', ['url' => $doc->drive_url, 'title' => $items->count() ? 'Course content (full)' : 'Course content'])
    @endif

    @if($items->count() > 4)
        <nav class="toc no-print" aria-label="Sections">
            <strong>Sections</strong>
            <ol>@foreach($items as $s)<li><a href="#sec-{{ $s->id }}">{{ $s->title }}</a></li>@endforeach</ol>
        </nav>
    @endif

    @foreach($items as $s)
        @php($topics = $s->topics ? explode("\n", $s->topics) : [])
        <section class="card" id="sec-{{ $s->id }}" aria-labelledby="st-{{ $s->id }}">
            <h2 class="sec__title" id="st-{{ $s->id }}">{{ $s->title }}</h2>
            @if($s->body)<div class="rich">{!! $s->body !!}</div>@endif
            @if($topics)
                <ul class="sec__topics {{ count($topics) > 5 ? 'sec__topics--cols' : '' }}">@foreach($topics as $t)<li>{{ $t }}</li>@endforeach</ul>
            @endif
            @if($s->link_url)
                <div class="sec__link no-print">
                    <a class="btn btn--primary" href="{{ $s->link_url }}" target="_blank" rel="noopener noreferrer">{{ $Docs::linkLabel($s->link_url, $s->link_label) }}</a>
                </div>
            @endif
        </section>
    @endforeach

    @if($items->isEmpty() && !$doc->drive_url)
        <div class="card">The course content will appear here soon.</div>
    @endif
@endsection
