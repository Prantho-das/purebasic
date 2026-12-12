@php
    $link = function ($l) {
        $l = trim((string) $l);
        return $l === '' ? '#' : (\Illuminate\Support\Str::startsWith($l, '/') ? url($l) : $l);
    };
@endphp
<section class="pbh-section" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="pbh-wrap">
        <div class="pbh-cta">
            <div class="pbh-cta-text">
                <h2>{{ $section->title }}</h2>
                @if ($section->setting('text'))<p>{{ $section->setting('text') }}</p>@endif
            </div>
            @if (count($section->items))
                <div class="pbh-actions">
                    @foreach ($section->items as $b)
                        <a href="{{ $link($b['link'] ?? '') }}" class="pbh-btn pbh-btn-lg {{ ($b['style'] ?? '') === 'light' ? 'pbh-btn-white' : 'pbh-btn-gold' }}">{{ $b['text'] }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
