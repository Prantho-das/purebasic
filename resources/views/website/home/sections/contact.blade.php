@php
    $link = function ($l) {
        $l = trim((string) $l);
        return $l === '' ? null : (\Illuminate\Support\Str::startsWith($l, '/') ? url($l) : $l);
    };
    $external = function ($l) { return (bool) preg_match('#^https?://#i', (string) $l); };
@endphp
<section class="pbh-section" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="pbh-wrap pbh-contact">
        <div class="pbh-contact-info">
            @if ($section->setting('eyebrow'))<p class="pbh-eyebrow">{{ $section->setting('eyebrow') }}</p>@endif
            <h2 class="pbh-h2">{{ $section->title }}</h2>
            <dl class="pbh-contact-rows">
                @foreach ($section->items as $row)
                    <div>
                        <dt>{{ $row['label'] }}</dt>
                        <dd>
                            @if ($link($row['link'] ?? ''))
                                <a href="{{ $link($row['link']) }}" @if ($external($row['link'])) target="_blank" rel="noopener" @endif>{{ $row['value'] }}</a>
                            @else
                                {{ $row['value'] }}
                            @endif
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>
        @php $mapEmbed = \App\HomeSection::mapEmbedUrl($section->setting('map_embed')); @endphp
        @if ($mapEmbed)
            <div class="pbh-map pbh-map--embed">
                <iframe src="{{ $mapEmbed }}" title="{{ $section->setting('map_note', 'Map') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                @if ($section->setting('map_link'))
                    <a href="{{ $section->setting('map_link') }}" class="pbh-map__open" target="_blank" rel="noopener">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.5-7-12a7 7 0 0114 0c0 5.5-7 12-7 12z"></path><circle cx="12" cy="9" r="2.5"></circle></svg>
                        {{ $section->setting('map_title', 'Open in Google Maps') }}
                    </a>
                @endif
            </div>
        @elseif ($section->setting('map_link'))
            <a href="{{ $section->setting('map_link') }}" class="pbh-map" target="_blank" rel="noopener">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.5-7-12a7 7 0 0114 0c0 5.5-7 12-7 12z"></path><circle cx="12" cy="9" r="2.5"></circle></svg>
                <strong>{{ $section->setting('map_title', 'Open in Google Maps') }}</strong>
                @if ($section->setting('map_note'))<span>{{ $section->setting('map_note') }}</span>@endif
            </a>
        @endif
    </div>
</section>
