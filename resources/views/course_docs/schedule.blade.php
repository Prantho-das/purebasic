@extends('course_docs._layout')
{{-- Class schedule page, in the format of the old pgbatch_schedule.html: one card per week with its dates,
     live class and exam days, topics and recorded videos. The current week is marked. --}}
@php
    $Docs = \App\Services\Admin\CourseDocuments::class;
    $d = function ($v, $fmt = 'j M') { return $v ? \Carbon\Carbon::parse($v)->format($fmt) : null; };
    $first = $items->pluck('starts_on')->filter()->min();
    $last = $items->map(function ($i) { return $i->ends_on ?: ($i->exam_on ?: $i->starts_on); })->filter()->max();
    $videos = $items->sum('videos');
    $current = $items->first(function ($i) use ($today) {
        return $i->starts_on && $today >= $i->starts_on && $today <= ($i->ends_on ?: $i->exam_on ?: $i->starts_on);
    });
    $sub = [];
    $sub[] = $items->count() . ' ' . str_plural('week', $items->count());
    if ($first) { $sub[] = $d($first, \Carbon\Carbon::parse($first)->year === \Carbon\Carbon::parse($last)->year ? 'j M' : 'j M Y') . ' – ' . $d($last, 'j M Y'); }
    if ($videos) { $sub[] = number_format($videos) . ' recorded videos'; }
@endphp

@section('sub'){{ implode(' · ', $sub) }}@endsection

@section('css')
    .now-link { display: inline-flex; margin: 0 0 16px; }
    .week { position: relative; }
    .week.is-past { opacity: .78; }
    .week.is-now { border-color: var(--now); box-shadow: 0 0 0 1px var(--now) inset, 0 6px 18px -8px rgba(6,118,71,.35); }
    .week__head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 6px 16px; padding-bottom: 10px; margin-bottom: 12px; border-bottom: 1px solid var(--border); }
    .week__title { margin: 0; font-size: 18px; font-weight: 700; color: var(--primary); }
    .week__dates { color: var(--muted); font-weight: 500; font-size: 15px; margin-left: 6px; font-variant-numeric: tabular-nums; }
    .week__tags { display: flex; flex-wrap: wrap; gap: 6px; }
    .tag { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; font-size: 13px; font-weight: 600; white-space: nowrap; }
    .tag svg { width: 14px; height: 14px; }
    .tag--live { background: var(--live-soft); color: var(--live); }
    .tag--exam { background: var(--exam-soft); color: var(--exam); }
    .tag--now { background: var(--now-soft); color: var(--now); }
    .topics { margin: 0; padding-left: 20px; color: var(--text); }
    .topics li { margin: 2px 0; break-inside: avoid; }
    @media (min-width: 700px) { .topics--cols { columns: 2; column-gap: 36px; } }
    .week__foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-top: 12px; color: var(--muted); font-size: 14px; }
    .week__note { margin-top: 10px; }
    @media print { .week.is-past { opacity: 1; } .week.is-now { box-shadow: none; } .tag { padding: 0 6px; } }
@endsection

@section('body')
    @if($doc->drive_url)
        @include('course_docs._drive', ['url' => $doc->drive_url, 'title' => 'Full schedule'])
    @endif

    @if($current && $items->count() > 3)
        <a class="btn btn--ghost now-link no-print" href="#week-{{ $current->id }}">Jump to this week: {{ $current->title }}</a>
    @endif

    @foreach($items as $w)
        @php
            $end = $w->ends_on ?: ($w->exam_on ?: $w->starts_on);
            $isNow = $current && $current->id === $w->id;
            $isPast = !$isNow && $end && $end < $today;
            $topics = $w->topics ? explode("\n", $w->topics) : [];
        @endphp
        <article class="card week {{ $isNow ? 'is-now' : '' }} {{ $isPast ? 'is-past' : '' }}" id="week-{{ $w->id }}" aria-labelledby="wt-{{ $w->id }}">
            <div class="week__head">
                <h2 class="week__title" id="wt-{{ $w->id }}">
                    {{ $w->title }}
                    @if($w->starts_on)<span class="week__dates">{{ $d($w->starts_on) }}{{ $w->ends_on ? ' – ' . $d($w->ends_on) : '' }}</span>@endif
                </h2>
                <div class="week__tags">
                    @if($isNow)<span class="tag tag--now">This week</span>@endif
                    @if($w->live_on)
                        <span class="tag tag--live"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 10l5-3v10l-5-3zM3 7h12v10H3z"/></svg>Live class {{ $d($w->live_on, 'D j M') }}</span>
                    @endif
                    @if($w->exam_on)
                        <span class="tag tag--exam"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 4h6v3H9zM7 5H5v16h14V5h-2M9 13l2 2 4-4"/></svg>Exam {{ $d($w->exam_on, 'D j M') }}</span>
                    @endif
                </div>
            </div>

            @if($topics)
                <ul class="topics {{ count($topics) > 5 ? 'topics--cols' : '' }}">
                    @foreach($topics as $t)<li>{{ $t }}</li>@endforeach
                </ul>
            @endif

            @if($w->body)
                <div class="week__note rich">{!! $w->body !!}</div>
            @endif

            @if($w->videos || $w->minutes || $w->link_url)
                <div class="week__foot">
                    <span>
                        @if($w->videos)Recorded videos: {{ number_format($w->videos) }}@endif
                        @if($w->videos && $w->minutes) · @endif
                        @if($w->minutes)Duration: {{ number_format($w->minutes) }}+ min @endif
                    </span>
                    @if($w->link_url)
                        <a class="btn btn--ghost no-print" href="{{ $w->link_url }}" target="_blank" rel="noopener noreferrer">{{ $Docs::linkLabel($w->link_url, $w->link_label) }}</a>
                    @endif
                </div>
            @endif
        </article>
    @endforeach

    @if($items->isEmpty() && !$doc->drive_url)
        <div class="card">The schedule will appear here soon.</div>
    @endif
@endsection
