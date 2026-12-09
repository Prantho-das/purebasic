{{--
    Free lectures / free exams landing page body.
    @include('website.partials.free_tracks', ['kind' => 'lectures'|'exams', 'counts' => [1 => n, 2 => n, 3 => n]])
    Text: Admin → CMS → Pages → Free learning.
--}}
@php
    $isLectures = $kind === 'lectures';
    $t = $page['tracks'];
    $icons = [
        'medicine'  => '<path d="M11 2v4"/><path d="M5 2v4"/><path d="M5 4H4a2 2 0 0 0-2 2v4a6 6 0 0 0 12 0V6a2 2 0 0 0-2-2h-1"/><path d="M8 16a6 6 0 0 0 12 0v-3"/><circle cx="20" cy="10" r="2"/>',
        'dentistry' => '<path d="M12 5.5C10.5 4 8.6 3.5 7 4 4.5 4.8 3.5 7.5 4.2 10.2c.5 1.9 1 3.6 1.3 5.6.4 2.6.9 5.2 2.3 5.2 1.6 0 1.6-3.5 2.4-5.4.4-.9 1-1.1 1.8-1.1s1.4.2 1.8 1.1c.8 1.9.8 5.4 2.4 5.4 1.4 0 1.9-2.6 2.3-5.2.3-2 .8-3.7 1.3-5.6.7-2.7-.3-5.4-2.8-6.2-1.6-.5-3.5 0-5 1.5Z"/>',
        'bcs'       => '<path d="M3 21h18"/><path d="M5 21V10"/><path d="M19 21V10"/><path d="M9 21v-7h6v7"/><path d="m2 10 10-6 10 6"/>',
    ];
    $tracks = [];
    foreach ([1 => 'medicine', 2 => 'dentistry', 3 => 'bcs'] as $id => $key) {
        $tracks[] = (object) [
            'key'   => $key,
            'title' => $t[$key . '_title'] ?: ucfirst($key),
            'text'  => $t[$key . '_text'],
            'count' => (int) ($counts[$id] ?? 0),
            'url'   => $isLectures ? url('/free_lectures/batch/' . $id) : url('/free_exam/batch/' . $id),
        ];
    }
    $noun = $isLectures ? 'lecture' : 'exam';
@endphp

<section class="sp-section">
    <div class="container ed-container-expand">
        <div class="sp-toolbar-head">
            @include('website.partials.page_heading', $page[$isLectures ? 'lectures' : 'exams'])
            <nav class="sp-switch" aria-label="Free learning">
                <a href="{{ route('free_lecture') }}" @if ($isLectures) aria-current="page" @endif>Free lectures</a>
                <a href="{{ route('free_exam') }}" @if (!$isLectures) aria-current="page" @endif>Free exams</a>
            </nav>
        </div>

        <div class="sp-tracks">
            @foreach ($tracks as $track)
                <a class="sp-track sp-track--{{ $track->key }}" href="{{ $track->url }}">
                    <span class="sp-track__icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $icons[$track->key] !!}</svg></span>
                    <h3>{{ $track->title }}</h3>
                    @if ($track->text)<p>{{ $track->text }}</p>@endif
                    <span class="sp-track__foot">
                        <span class="sp-track__count">
                            @if ($track->count > 0){{ $track->count }} free {{ \Illuminate\Support\Str::plural($noun, $track->count) }}@else Free {{ \Illuminate\Support\Str::plural($noun) }}@endif
                        </span>
                        <span class="sp-track__go">{{ $isLectures ? 'Browse subjects' : 'See exams' }}
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                        </span>
                    </span>
                </a>
            @endforeach
        </div>

        <p class="sp-note">
            New here? Watch <a href="{{ route('help') }}">how to {{ $isLectures ? 'watch free lectures' : 'take part in free exams' }}</a>.
            Want the full course? <a href="{{ url('/batches') }}">See all courses</a>.
        </p>
    </div>
</section>
