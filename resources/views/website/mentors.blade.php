@extends('layouts.register')
@section('content')
{{-- Mentors (/mentors). Text: Admin → CMS → Pages → Mentors. Mentors: Admin → Mentors. Founder: CMS → Pages → About us. --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=8">

@php
    $photo = function ($file) {
        $path = $file ? 'uploads/mentor/' . $file : null;
        $size = $path && is_file(public_path($path)) ? @getimagesize(public_path($path)) : false;
        return ($size && $size[0] >= 100 && $size[1] >= 100) ? asset($path) : asset('assets/images/placeholder.svg');
    };
    $founderPhoto = !empty($founder['photo']) && is_file(storage_path('app/public/' . $founder['photo']))
        ? asset('storage/' . $founder['photo']) : asset('assets/images/placeholder.svg');
    $credentials = array_filter((array) $founder['credentials']);
    $founderCv = !empty($founder['cv']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($founder['cv']) ? asset('storage/' . $founder['cv']) : null;
    $showFounder = $page['founder']['_visible'] && trim((string) $founder['name']) !== '';
@endphp

@include('website.partials.page_banner', ['title' => $page['banner']['title'] ?: 'Our mentors'])

<section class="sp-section">
    <div class="container ed-container-expand">
        @include('website.partials.page_heading', $page['intro'])

        @if ($showFounder)
            <article class="sp-founder">
                <div class="sp-founder__photo">
                    <img src="{{ $founderPhoto }}" alt="{{ $founder['name'] }}" loading="lazy">
                </div>
                <div class="sp-founder__body">
                    <span class="sp-tag">{{ $page['founder']['heading'] ?: 'Founder' }}</span>
                    <h3>{{ $founder['name'] }}</h3>
                    @if ($founder['role'])<p class="sp-founder__role">{{ $founder['role'] }}</p>@endif
                    @if (count($credentials))
                        <ul class="sp-founder__creds">
                            @foreach ($credentials as $line)<li>{{ $line }}</li>@endforeach
                        </ul>
                    @endif
                    @if ($founder['reg_no'])<p class="sp-founder__reg">{{ $founder['reg_no'] }}</p>@endif
                    @if ($founderCv)
                        <a href="{{ $founderCv }}" class="sp-link-arrow sp-founder__cv" target="_blank" rel="noopener">{{ $founder['cv_label'] ?: 'Download full CV (PDF)' }}
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 4v12"/><path d="m6 10 6 6 6-6"/><path d="M5 20h14"/></svg>
                        </a>
                    @endif
                    <a href="{{ route('aboutUs') }}" class="sp-link-arrow">More about Pure Basic
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </a>
                </div>
            </article>
        @endif

        @if ($mentors->count())
            <div class="sp-mentors">
                @foreach ($mentors as $mentor)
                    <article class="sp-mentor">
                        <div class="sp-mentor__photo">
                            <img src="{{ $photo($mentor->image) }}" alt="{{ $mentor->name }}" loading="lazy">
                        </div>
                        <div class="sp-mentor__body">
                            <h3>{{ $mentor->name }}</h3>
                            @if ($mentor->designation)<div class="pb-rich">{!! \App\Support\RichText::show($mentor->designation) !!}</div>@endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="sp-empty">
                <h3>Mentors coming soon</h3>
                <p>We’re adding our mentors’ profiles. Please check back shortly.</p>
            </div>
        @endif

        <div class="sp-after">
            @include('website.partials.page_callout', ['c' => $page['callout']])
        </div>
    </div>
</section>
@endsection
