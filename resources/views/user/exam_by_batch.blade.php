@extends('layouts.register')
@section('content')
{{-- Model tests of a batch: free exams (/free_exam/batch/{id}) and a student's course exams (/exam_by_batch/{id}). Styles: site-pages.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=5">

@php
    $totalExams = $exams_raw->total();
    $batchName = $batch_info->plan ?? 'Exams';
    $crumbs = $free
        ? [['Free exams', route('free_exam')]]
        : [['My exams', url('/exam/user/' . Session::get('id'))]];
    $start = ($exams_raw->perPage() * ($exams_raw->currentPage() - 1)) + 1;
@endphp

@include('website.partials.page_banner', ['title' => $batchName, 'crumbs' => $crumbs])

<section class="sp-section">
    <div class="container ed-container-expand">
        <div class="sp-toolbar-head">
            @include('website.partials.page_heading', [
                'eyebrow' => $free ? 'Free model tests' : 'Model tests',
                'heading' => $totalExams . ' ' . \Illuminate\Support\Str::plural('exam', $totalExams) . ' to practise',
                'text'    => 'Pick a test to start. The timer begins as soon as the test opens, so make sure you have the time to finish it.',
            ])
            @if ($free)
                <a href="{{ route('help') }}" class="sp-btn-ghost">How free exams work</a>
            @endif
        </div>

        @if ($free && !Session::get('id'))
            <div class="sp-alert sp-alert--info" role="note">
                <span>You’ll need to <a href="{{ route('student.login') }}">log in</a> or <a href="{{ route('student.register') }}">create a free account</a> to sit an exam, so we can save your result.</span>
            </div>
        @endif

        @if ($exams_raw->isEmpty())
            <div class="sp-empty">
                <h3>No exams here yet</h3>
                <p>No model tests have been added to this {{ $free ? 'track' : 'course' }} yet. Please check back soon.</p>
            </div>
        @else
            <ol class="sp-lessons">
                @foreach ($exams_raw as $exam)
                    <li class="sp-lesson">
                        <span class="sp-lesson__num" aria-hidden="true">{{ $start++ }}</span>
                        <div class="sp-lesson__main">
                            <span class="sp-lesson__title">{{ $exam->name }}</span>
                            <div class="sp-lesson__links">
                                @if ($exam->exam_in_minutes)<span class="sp-meta">{{ $exam->exam_in_minutes }} marks</span>@endif
                                @if ($exam->ex_time)<span class="sp-meta">{{ $exam->ex_time }} minutes</span>@endif
                            </div>
                        </div>
                        <a class="sp-play" href="{{ url('/spacialmodeltest-examm/' . $exam->id) }}" aria-label="Start {{ $exam->name }}">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M8 5.5v13l11-6.5z"/></svg>
                            <span>Start</span>
                        </a>
                    </li>
                @endforeach
            </ol>

            @if ($exams_raw->hasPages())
                <nav class="sp-pager" aria-label="Exam pages">{{ $exams_raw->links() }}</nav>
            @endif
        @endif
    </div>
</section>
@endsection
