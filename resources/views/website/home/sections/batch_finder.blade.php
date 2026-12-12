{{-- Batch finder (new design): track tabs, category chips and course cards. Filtering is done by assets/js/home.js. --}}
@php
    $data = ($finder && $finder->id === $section->id) ? $finderData : \App\Support\HomeBatchFinder::build($section);
    $tracks = $data['tracks'];
    $courses = $data['courses'];
    $active = ($finder && $finder->id === $section->id) ? $defaultTrack : ($tracks[0]['key'] ?? null);
    $button = $section->setting('button_text', 'Enroll');
    $trackNames = collect($tracks)->pluck('name', 'key');
@endphp
<section class="pbh-section" @if ($anchor) id="{{ $anchor }}" @endif data-finder data-track="{{ $active }}" data-level="all">
    <div class="pbh-wrap">
        <div class="pbh-finder-head">
            <div>
                @if ($section->setting('eyebrow'))<p class="pbh-eyebrow">{{ $section->setting('eyebrow') }}</p>@endif
                <h2 class="pbh-h2">{{ $section->title }}</h2>
            </div>
            @if (count($tracks) > 1)
                <div class="pbh-tabs" role="tablist" aria-label="Tracks">
                    @foreach ($tracks as $track)
                        <button type="button" role="tab" class="pbh-tab" data-set-track="{{ $track['key'] }}" aria-selected="{{ $track['key'] === $active ? 'true' : 'false' }}">{{ $track['name'] }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        @foreach ($tracks as $track)
            @if (count($track['levels']) > 1)
                <div class="pbh-chips" data-for-track="{{ $track['key'] }}" @if ($track['key'] !== $active) hidden @endif>
                    <button type="button" class="pbh-chip" data-set-level="all" aria-pressed="true">All <span>{{ $track['count'] }}</span></button>
                    @foreach ($track['levels'] as $level)
                        <button type="button" class="pbh-chip" data-set-level="{{ $level['id'] }}" aria-pressed="false">{{ $level['name'] }} <span>{{ $level['count'] }}</span></button>
                    @endforeach
                </div>
            @endif
        @endforeach

        <div class="pbh-cards">
            @foreach ($courses as $course)
                <article class="pbh-course" data-tracks="{{ implode(' ', $course['tracks']) }}" data-level="{{ $course['category'] }}" @if (!in_array($active, $course['tracks'], true)) hidden @endif>
                    <div class="pbh-course-top">
                        <span class="pbh-pill">{{ $course['level'] ?? $trackNames[$course['tracks'][0]] ?? 'Course' }}</span>
                        @if ($course['duration'])
                            <span class="pbh-course-time">{!! \App\Support\HomeIcons::svg('clock', 14) !!}{{ $course['duration'] }}</span>
                        @endif
                    </div>
                    <h3>{{ $course['title'] }}</h3>
                    <p class="pbh-course-desc">{{ $course['desc'] }}</p>
                    <div class="pbh-course-foot">
                        <div title="{{ $course['fee_text'] }}">
                            @if ($course['price'])<div class="pbh-price">{{ $course['price'] }}</div>@endif
                            @if ($course['price_note'])<div class="pbh-price-note">{{ $course['price_note'] }}</div>@endif
                        </div>
                        <a href="{{ $course['link'] }}" class="pbh-btn pbh-btn-teal" aria-label="{{ $button }}: {{ $course['title'] }}">{{ $button }}</a>
                    </div>
                </article>
            @endforeach
        </div>

        @foreach ($tracks as $track)
            @if ($track['count'] === 0)
                <div class="pbh-empty" data-for-track="{{ $track['key'] }}" @if ($track['key'] !== $active) hidden @endif>
                    <h3>{{ $track['name'] }} batches coming soon</h3>
                    @if ($section->setting('empty_text'))<p>{{ $section->setting('empty_text') }}</p>@endif
                    @if ($section->setting('empty_link') && $section->setting('empty_button'))
                        <a href="{{ $section->setting('empty_link') }}" class="pbh-btn pbh-btn-teal" target="_blank" rel="noopener">{{ $section->setting('empty_button') }}</a>
                    @endif
                </div>
            @endif
        @endforeach
    </div>
</section>
