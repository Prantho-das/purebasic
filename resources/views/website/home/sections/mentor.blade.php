{{-- Mentors (new design). Uses the existing Mentors section content: mentor, photo, bio. --}}
@php
    $mentors = \App\Mentor::whereIn('id', collect($section->items)->map(function ($m) { return $m['mentor_id'] ?? $m['name'] ?? null; })->filter()->all())->get()->keyBy('id');
    // Mentors with an order number (Admin → Mentors) come first, 1 before 2; the rest keep the section's order.
    $mentorItems = collect($section->items)->values()->map(function ($item, $i) use ($mentors) {
        $m = $mentors->get($item['mentor_id'] ?? $item['name'] ?? null);
        return ['item' => $item, 'key' => [$m && $m->serial !== null ? 0 : 1, $m && $m->serial !== null ? (int) $m->serial : 0, $i]];
    })->sort(function ($a, $b) { return $a['key'] <=> $b['key']; })->pluck('item');
@endphp
<section class="pbh-section {{ $afterBand ?? false ? 'pbh-pt0' : '' }}" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="pbh-wrap">
        <p class="pbh-eyebrow">Mentors</p>
        <h2 class="pbh-h2">{{ $section->title }}</h2>
        <div class="pbh-mentors">
            @foreach ($mentorItems as $item)
                @php
                    $info = $mentors->get($item['mentor_id'] ?? $item['name'] ?? null);
                    if (!$info) continue;
                    $photo = !empty($item['image']) ? 'storage/' . $item['image'] : (!empty($info->image) ? 'uploads/mentor/' . $info->image : null);
                    $photoUrl = $photo && is_file(public_path($photo)) ? asset($photo) : asset('assets/images/placeholder.svg');
                @endphp
                <article class="pbh-mentor">
                    <img src="{{ $photoUrl }}" alt="{{ $info->name }}" loading="lazy" width="112" height="132">
                    <div>
                        <h3>{{ $info->name }}</h3>
                        @if ($info->designation)<div class="pbh-mentor-role pb-rich">{!! \App\Support\RichText::show($info->designation) !!}</div>@endif
                        @if (!empty($item['bio']))<p class="pbh-mentor-bio">{{ $item['bio'] }}</p>@endif
                        @if (!empty($item['youtube_url']))
                            <a class="pbh-mentor-video popup-youtube" href="{{ $item['youtube_url'] }}">{!! \App\Support\HomeIcons::svg('play', 14) !!} Watch video</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
