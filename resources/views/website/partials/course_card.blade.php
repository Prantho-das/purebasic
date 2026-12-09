{{-- One course card. Needs $c = Batchpackage::card(). Styles in public/assets/css/courses.css. --}}
@php
    $icon = function ($name) {
        $paths = [
            'cap'   => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/><path d="M22 10v6"/>',
            'board' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/><path d="m7 10 3 3 7-7"/>',
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'tag'   => '<path d="M12.6 2.6A2 2 0 0 0 11.2 2H4a2 2 0 0 0-2 2v7.2a2 2 0 0 0 .6 1.4l8.7 8.7a2.4 2.4 0 0 0 3.4 0l6.6-6.6a2.4 2.4 0 0 0 0-3.4z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
            'arrow' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
            'check' => '<path d="M20 6 9 17l-5-5"/>',
        ];
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[$name] . '</svg>';
    };
@endphp
<article class="course-card">
    <a href="{{ $c->details }}" class="course-card__media {{ $c->cover ? 'has-cover' : 'is-' . $c->type }}" tabindex="-1" aria-hidden="true">
        @if ($c->cover)
            <img src="{{ $c->cover }}" alt="" loading="lazy">
        @else
            <span class="course-card__icon">{!! $icon($c->type === 'workshop' ? 'board' : 'cap') !!}</span>
        @endif
        <span class="course-card__type">{{ $c->type === 'workshop' ? 'Workshop' : 'Course' }}</span>
        @if ($c->enrolled)
            <span class="course-card__enrolled">{!! $icon('check') !!} Enrolled</span>
        @endif
    </a>

    <div class="course-card__body">
        <h3 class="course-card__title"><a href="{{ $c->details }}">{{ $c->title }}</a></h3>

        <ul class="course-card__meta">
            @if ($c->for)
                <li title="{{ $c->for }}">{!! $icon('users') !!}<span class="clamp-2">{{ $c->for }}</span></li>
            @endif
            @if ($c->duration)
                <li>{!! $icon('clock') !!}<span>{{ $c->duration }}</span></li>
            @endif
        </ul>

        @if (count($c->prices))
            <div class="course-card__price">
                {!! $icon('tag') !!}
                <ul>
                    @foreach ($c->prices as $price)
                        <li>{{ $price }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="course-card__actions">
            <a href="{{ $c->details }}" class="course-btn course-btn--ghost">Details</a>
            @if ($c->enrolled)
                <a href="{{ $c->details }}" class="course-btn course-btn--done">{!! $icon('check') !!} Enrolled</a>
            @else
                <a href="{{ $c->enroll }}" class="course-btn course-btn--primary">Enroll now {!! $icon('arrow') !!}</a>
            @endif
        </div>
    </div>
</article>
