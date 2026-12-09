{{-- Section heading: small label, heading with one highlighted word, text.
     @include('website.partials.page_heading', ['eyebrow' => ..., 'heading' => ..., 'highlight' => ..., 'text' => ...]) --}}
@php
    $headingText = (string) ($heading ?? '');
    $word = trim((string) ($highlight ?? ''));
    $headingHtml = e($headingText);
    if ($word !== '' && stripos($headingText, $word) !== false) {
        // escaped first, so admin text can't add HTML
        $headingHtml = preg_replace('/' . preg_quote(e($word), '/') . '/i', '<span class="sp-mark">$0</span>', $headingHtml, 1);
    }
@endphp
<div class="sp-head">
    @if (!empty($eyebrow))
        <div class="section-title-space sp-sub">
            <div class="section-sub-title"><h6>{{ $eyebrow }}</h6></div>
        </div>
    @endif
    @if ($headingText !== '')
        <h2 class="sp-h2">{!! $headingHtml !!}</h2>
    @endif
    @if (!empty($text))
        <p class="sp-lead">{{ $text }}</p>
    @endif
</div>
