@extends('layouts.register')
@section('content')
{{-- Chapters of one subject, for logged-in students (/my/chapter/{subject id}). Styles: site-pages.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=5">

@php $subjectName = str_replace('_', ' ', $subject->name); @endphp

@include('website.partials.page_banner', ['title' => $subjectName])

<section class="sp-section">
    <div class="container ed-container-expand">
        @include('website.partials.page_heading', [
            'eyebrow' => 'My classes',
            'heading' => 'Choose a chapter',
            'text'    => 'Open a chapter to see its lectures, notes and quizzes.',
        ])

        @if ($chapter->count())
            <ol class="sp-rows">
                @foreach ($chapter as $n => $cat)
                    @php $total = (int) ($counts[$cat->id] ?? 0); @endphp
                    <li class="sp-row">
                        <span class="sp-row__num" aria-hidden="true">{{ $n + 1 }}</span>
                        <a class="sp-row__main" href="{{ url('/my/class/' . $cat->id) }}">
                            <span class="sp-row__title">{{ $cat->name }}</span>
                            <span class="sp-row__meta">{{ $total ? $total . ' ' . \Illuminate\Support\Str::plural('lecture', $total) : 'No lectures yet' }}</span>
                        </a>
                        @if ($cat->literature)
                            <a class="sp-chip" href="{{ $cat->literature }}" target="_blank" rel="noopener">Literature<span class="visually-hidden"> for {{ $cat->name }} (opens in a new tab)</span></a>
                        @endif
                        <svg class="sp-row__go" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"/></svg>
                    </li>
                @endforeach
            </ol>
        @else
            <div class="sp-empty">
                <h3>No chapters yet</h3>
                <p>{{ $subjectName }} has no chapters yet.</p>
            </div>
        @endif
    </div>
</section>
@endsection
