@extends('layouts.register')
@section('content')
{{-- Free book library. Text: Admin → CMS → Pages → Books. Books: Admin → Books. Styles: site-pages.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=5">

@php
    $intro = $page['intro'];
    $request = $page['request'];
    $link = function ($href) {
        $href = trim((string) $href);
        return \Illuminate\Support\Str::startsWith($href, '/') ? url($href) : ($href ?: '#');
    };
    // Covers without an uploaded image get a colour picked from the title, so each book looks different.
    $palette = [['#0e2a47', '#13466f'], ['#0380b4', '#02b3e4'], ['#12806d', '#1db097'], ['#4b3f8f', '#6c5dd3'], ['#8a3b2e', '#c4583f'], ['#33415c', '#5c677d']];
    $items = $books->map(function ($b) use ($palette) {
        $file = $b->image ? public_path('uploads/user/' . $b->image) : null;
        $name = \App\Batchpackage::tidy($b->name);
        return (object) [
            'name'   => $name,
            'url'    => preg_match('#^https?://#i', trim((string) $b->url)) ? trim($b->url) : null,
            'cover'  => $file && is_file($file) ? asset('uploads/user/' . $b->image) : null,
            'colors' => $palette[abs(crc32($name)) % count($palette)],
        ];
    })->filter(function ($b) { return $b->name !== ''; })->values();
@endphp

@include('website.partials.page_banner', ['title' => $page['banner']['title'] ?: 'Books'])

<section class="sp-section sp-soft">
    <div class="container ed-container-expand">
        <div class="sp-toolbar-head">
            @include('website.partials.page_heading', $intro)
            @if ($intro['show_search'] && $items->count() > 6)
                <label class="sp-search">
                    <span class="sr-only">Search books</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="search" id="bookSearch" placeholder="Search books, e.g. anatomy" autocomplete="off">
                </label>
            @endif
        </div>

        @if ($items->isEmpty())
            <div class="sp-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/></svg>
                <h3>No books yet</h3>
                <p>New books are added regularly. Please check back soon.</p>
            </div>
        @else
            <p class="sp-count" id="bookCount" aria-live="polite">{{ $items->count() }} {{ \Illuminate\Support\Str::plural('book', $items->count()) }}</p>

            <ul class="sp-books" id="bookGrid">
                @foreach ($items as $b)
                    <li data-search="{{ strtolower($b->name) }}">
                        <a class="sp-book" href="{{ $b->url ?: '#' }}" @if ($b->url) target="_blank" rel="noopener" @else aria-disabled="true" @endif>
                            <span class="sp-book__cover">
                                @if ($b->cover)
                                    <img src="{{ $b->cover }}" alt="" loading="lazy">
                                @else
                                    <span class="sp-book__art" style="--c1: {{ $b->colors[0] }}; --c2: {{ $b->colors[1] }}">
                                        <span class="sp-book__art-title">{{ $b->name }}</span>
                                        <span class="sp-book__art-brand">Pure Basic library</span>
                                    </span>
                                @endif
                            </span>
                            <span class="sp-book__name">{{ $b->name }}</span>
                            <span class="sp-book__cta">
                                @if ($b->url)
                                    <span>Read on <span class="sp-hide-sm">Google </span>Drive</span>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                                    <span class="sr-only">(opens in a new tab)</span>
                                @else
                                    Link coming soon
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="sp-empty" id="bookNoMatch" hidden>
                <h3>No books match your search</h3>
                <p>Try another word or <button type="button" id="bookReset">show all books</button></p>
            </div>
        @endif

        @if ($request['_visible'] && ($request['heading'] || $request['text']))
            <div class="sp-callout">
                <span class="sp-callout__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/></svg></span>
                <div class="sp-callout__text">
                    @if ($request['heading'])<h3>{{ $request['heading'] }}</h3>@endif
                    @if ($request['text'])<p>{{ $request['text'] }}</p>@endif
                </div>
                @if ($request['button_text'])
                    <a href="{{ $link($request['button_link']) }}" class="common-btn-design sp-btn">{{ $request['button_text'] }}
                        <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                    </a>
                @endif
            </div>
        @endif
    </div>
</section>

<script>
(function () {
    var input = document.getElementById('bookSearch');
    if (!input) return;
    var items = document.querySelectorAll('#bookGrid > li'), count = document.getElementById('bookCount'), none = document.getElementById('bookNoMatch');
    function apply() {
        var q = input.value.trim().toLowerCase(), shown = 0;
        items.forEach(function (li) { var ok = !q || li.getAttribute('data-search').indexOf(q) !== -1; li.hidden = !ok; if (ok) shown++; });
        count.textContent = shown + ' ' + (shown === 1 ? 'book' : 'books');
        none.hidden = shown !== 0;
    }
    input.addEventListener('input', apply);
    document.getElementById('bookReset').addEventListener('click', function () { input.value = ''; apply(); input.focus(); });
})();
</script>
@endsection
