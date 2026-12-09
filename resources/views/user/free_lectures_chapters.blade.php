@extends('layouts.register')
@section('content')
{{-- Free lectures, step 2: chapters of a subject (/free_lectures/batch/{b}/subject/{s}/chapter). Styles: site-pages.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=5">

@php
    $subjectName = str_replace('_', ' ', $subject_info->name);
    // "Week N" chapters are renumbered from the batch's starting week (fild_8) and listed in that order
    $rows = [];
    foreach ($chapters->flatten(1) as $i => $chapter) {
        $name = $chapter->name;
        $order = $startsFrom != 'null' ? $i : $i + 1;
        if (substr($name, 0, 4) == 'Week' && $startsFrom != 'null') {
            $from = (int) $startsFrom;
            $week = (int) substr($name, 5);
            $week = $week >= $from ? $week + 1 - $from : 21 + $week - $from;
            $name = 'Week ' . $week;
            $order = $week;
        }
        $rows[] = (object) ['name' => $name, 'order' => $order, 'pos' => $i, 'chapter' => $chapter];
    }
    usort($rows, function ($a, $b) { return [$a->order, $a->pos] <=> [$b->order, $b->pos]; });
@endphp

@include('website.partials.page_banner', [
    'title' => $subjectName, 'crumbs' => [['Free lectures', route('free_lecture')], [$track, url('/free_lectures/batch/' . $batch_id)]],
])

<section class="sp-section">
    <div class="container ed-container-expand">
        @include('website.partials.page_heading', [
            'eyebrow' => 'Step 2 of 3',
            'heading' => 'Choose a chapter',
            'text'    => 'Open a chapter to see its free lectures. Some chapters also have reading material.',
        ])

        @if (count($rows))
            <ol class="sp-rows">
                @foreach ($rows as $n => $row)
                    <li class="sp-row">
                        <span class="sp-row__num" aria-hidden="true">{{ $n + 1 }}</span>
                        <a class="sp-row__main" href="{{ url('/free_lectures/batch/' . $batch_id . '/subject/' . $subject_id . '/chapter/' . $row->chapter->id . '/classes') }}">
                            <span class="sp-row__title">{{ $row->name }}</span>
                            <span class="sp-row__meta">View lectures</span>
                        </a>
                        @if ($row->chapter->literature)
                            <a class="sp-chip" href="{{ $row->chapter->literature }}" target="_blank" rel="noopener">Literature<span class="visually-hidden"> for {{ $row->name }} (opens in a new tab)</span></a>
                        @endif
                        <svg class="sp-row__go" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m9 6 6 6-6 6"/></svg>
                    </li>
                @endforeach
            </ol>
        @else
            <div class="sp-empty">
                <h3>No chapters yet</h3>
                <p>There are no free chapters in {{ $subjectName }} yet. <a href="{{ url('/free_lectures/batch/' . $batch_id) }}">Choose another subject</a>.</p>
            </div>
        @endif
    </div>
</section>
@endsection
