@extends('layouts.register')
@section('content')
{{-- Free lectures, step 1: subjects of a track (/free_lectures/batch/{batch_id}). Styles: site-pages.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=5">

@php $subjects = $categories->flatten(1); @endphp

@include('website.partials.page_banner', [
    'title' => $track . ' free lectures', 'crumbTitle' => $track,
    'crumbs' => [['Free lectures', route('free_lecture')]],
])

<section class="sp-section">
    <div class="container ed-container-expand">
        @include('website.partials.page_heading', [
            'eyebrow' => 'Step 1 of 3',
            'heading' => 'Choose a subject',
            'text'    => 'Pick a subject to see its chapters and the free lectures in each one.',
        ])

        @if ($subjects->count())
            <div class="sp-tiles">
                @foreach ($subjects as $subject)
                    <a class="sp-tile" href="{{ url('/free_lectures/batch/' . $batch_id . '/subject/' . $subject->id . '/chapter') }}">
                        <span class="sp-tile__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/></svg></span>
                        <span class="sp-tile__name">{{ str_replace('_', ' ', $subject->name) }}</span>
                        <svg class="sp-tile__go" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"/></svg>
                    </a>
                @endforeach
            </div>
        @else
            <div class="sp-empty">
                <h3>No free lectures here yet</h3>
                <p>We haven’t added free lectures for {{ $track }} yet. <a href="{{ route('free_lecture') }}">Try another track</a>.</p>
            </div>
        @endif
    </div>
</section>
@endsection
