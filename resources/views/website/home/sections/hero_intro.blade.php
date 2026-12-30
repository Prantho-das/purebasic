{{-- Hero (new design). Settings: badge, title_accent, text, buttons, picker card. Items: numbers. --}}
@php
    $statValue = function ($stat) {
        switch ($stat['source'] ?? 'text') {
            case 'batches':  return number_format(\App\Batchpackage::where('showing_status', 1)->count());
            case 'students': return number_format(\App\Student::count());
            default:         return $stat['value'] ?? '';
        }
    };
    $stats = array_slice($section->items, 0, 3);
    $tracks = $finderData['tracks'] ?? [];
    $link = function ($l, $fallback = '#') {
        $l = trim((string) $l);
        return $l === '' ? $fallback : (\Illuminate\Support\Str::startsWith($l, '/') ? url($l) : $l);
    };
@endphp
<section class="pbh-hero" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="pbh-wrap pbh-hero-grid">
        <div class="pbh-hero-main">
            @if ($section->setting('badge'))
                <p class="pbh-hero-badge">{{ $section->setting('badge') }}</p>
            @endif
            <h1 class="pbh-hero-title">{{ $section->title }}@if ($section->setting('title_accent'))<br><span>{{ $section->setting('title_accent') }}</span>@endif</h1>
            @if ($section->setting('text'))
                <p class="pbh-hero-text">{{ $section->setting('text') }}</p>
            @endif
            @php
                // Logged-in students also get a button to their courses (the My Courses tab of their profile)
                $myCourses = \App\Menu::viewerIsStudent() ? url('/student/profile/' . session('id')) . '#courses' : null;
            @endphp
            @if ($section->setting('btn1_text') || $section->setting('btn2_text') || $myCourses)
                <div class="pbh-actions">
                    @if ($section->setting('btn1_text'))
                        <a href="{{ $link($section->setting('btn1_link'), '#batches') }}" class="pbh-btn pbh-btn-gold pbh-btn-lg">{{ $section->setting('btn1_text') }}</a>
                    @endif
                    @if ($myCourses)
                        <a href="{{ $myCourses }}" class="pbh-btn pbh-btn-ghost pbh-btn-lg"><i class="fa-regular fa-book-open" aria-hidden="true"></i> {{ $section->setting('courses_btn_text') ?: 'Go To My Courses' }}</a>
                    @endif
                    @if ($section->setting('btn2_text'))
                        <a href="{{ $link($section->setting('btn2_link')) }}" class="pbh-btn pbh-btn-ghost pbh-btn-lg">{{ $section->setting('btn2_text') }}</a>
                    @endif
                </div>
            @endif
            @if (count($stats))
                <dl class="pbh-stats">
                    @foreach ($stats as $stat)
                        <div><dd>{{ $statValue($stat) }}</dd><dt>{{ $stat['label'] }}</dt></div>
                    @endforeach
                </dl>
            @endif
        </div>
        @if (count($tracks) && !($tracks[0]['key'] === 'all' && count($tracks) === 1))
            <div class="pbh-picker">
                <h2>{{ $section->setting('picker_title', 'What are you preparing for?') }}</h2>
                @if ($section->setting('picker_text', 'Pick your track to see the right batches.'))
                    <p>{{ $section->setting('picker_text', 'Pick your track to see the right batches.') }}</p>
                @endif
                <div class="pbh-picker-list">
                    @foreach ($tracks as $track)
                        <a href="#batches" class="pbh-track {{ $track['key'] === $defaultTrack ? 'is-on' : '' }}" data-pick-track="{{ $track['key'] }}">
                            <span class="pbh-track-icon">{!! \App\Support\HomeIcons::svg($track['icon'], 22) !!}</span>
                            <span class="pbh-track-text"><strong>{{ $track['name'] }}</strong>@if ($track['sub'])<small>{{ $track['sub'] }}</small>@endif</span>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" class="pbh-track-arrow"><path d="M9 6l6 6-6 6"></path></svg>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
