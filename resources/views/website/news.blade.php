@extends('layouts.register')
@section('content')
{{-- News (/news): links to official notice boards. Text and links: Admin → CMS → Pages → News. --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">

@php
    $src = $page['sources'];
    $sources = collect(range(1, 4))->map(function ($i) use ($src) {
        $url = trim((string) ($src["source{$i}_url"] ?? ''));
        return (object) [
            'name' => trim((string) ($src["source{$i}_name"] ?? '')),
            'text' => trim((string) ($src["source{$i}_text"] ?? '')),
            'url'  => preg_match('~^https?://~i', $url) ? $url : null,
            'host' => preg_match('~^https?://~i', $url) ? preg_replace('~^www\.~', '', (string) parse_url($url, PHP_URL_HOST)) : '',
        ];
    })->filter(function ($s) { return $s->name !== '' && $s->url; });
@endphp

@include('website.partials.page_banner', ['title' => $page['banner']['title'] ?: 'News'])

<section class="sp-section">
    <div class="container ed-container-expand">
        @include('website.partials.page_heading', $page['intro'])

        @if ($sources->count())
            <div class="sp-sources">
                @foreach ($sources as $s)
                    <a class="sp-source" href="{{ $s->url }}" target="_blank" rel="noopener">
                        <span class="sp-source__badge" aria-hidden="true">{{ \Illuminate\Support\Str::limit($s->name, 5, '') }}</span>
                        <h3>{{ $s->name }}</h3>
                        @if ($s->text)<p>{{ $s->text }}</p>@endif
                        <span class="sp-source__foot">
                            <span>{{ $s->host }}</span>
                            <span class="sp-source__go">Open notices
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7"/><path d="M8 7h9v9"/></svg>
                            </span>
                        </span>
                        <span class="visually-hidden">(opens in a new tab)</span>
                    </a>
                @endforeach
            </div>
        @endif

        <p class="sp-note">Looking for Pure Basic announcements? Course notices are on the <a href="{{ url('/notices') }}">Notices</a> page.</p>
    </div>
</section>
@endsection
