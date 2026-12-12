<section class="pbh-section pbh-band-white" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="pbh-wrap">
        @if ($section->setting('eyebrow'))<p class="pbh-eyebrow">{{ $section->setting('eyebrow') }}</p>@endif
        <h2 class="pbh-h2 pbh-narrow">{{ $section->title }}</h2>
        <div class="pbh-features">
            @foreach ($section->items as $f)
                <div class="pbh-feature">
                    <span class="pbh-feature-icon">{!! \App\Support\HomeIcons::svg($f['icon'] ?? 'star', 20) !!}</span>
                    <h3>{{ $f['name'] }}</h3>
                    @if (!empty($f['desc']))<p>{{ $f['desc'] }}</p>@endif
                </div>
            @endforeach
        </div>
    </div>
</section>
