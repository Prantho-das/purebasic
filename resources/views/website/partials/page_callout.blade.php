{{-- Navy box with a heading, text and one button. ['c' => section values (heading, text, button_text, button_link, _visible)] --}}
@if (!empty($c['_visible']) && (trim((string) $c['heading']) !== '' || trim((string) $c['text']) !== ''))
    @php
        $calloutHref = trim((string) $c['button_link']);
        $calloutHref = \Illuminate\Support\Str::startsWith($calloutHref, '/') ? url($calloutHref) : ($calloutHref ?: '#');
    @endphp
    <div class="sp-callout">
        <span class="sp-callout__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/><path d="M8 12h.01"/><path d="M12 12h.01"/><path d="M16 12h.01"/></svg></span>
        <div class="sp-callout__text">
            @if ($c['heading'])<h3>{{ $c['heading'] }}</h3>@endif
            @if ($c['text'])<p>{{ $c['text'] }}</p>@endif
        </div>
        @if ($c['button_text'])
            <a href="{{ $calloutHref }}" class="common-btn-design sp-btn">{{ $c['button_text'] }}
                <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
            </a>
        @endif
    </div>
@endif
