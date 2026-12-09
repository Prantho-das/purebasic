@extends('layouts.admin')
{{-- Course access: for each approved enrolment, the links its course cards give the student.
     A student can open them only while the subscription runs. $focus highlights one link (old URLs). --}}
@php
    $day = function ($v) { return $v && strpos((string) $v, '0000') !== 0 && ($d = \Carbon\Carbon::parse($v)) && $d->year >= 2000 ? $d->format('j M Y') : null; };
    $states = [
        'active' => ['success', 'Active'], 'expiring' => ['warning', 'Ends soon'], 'expired' => ['neutral', 'Expired'],
    ];
    $kinds = [
        'content' => ['fild_4', 'Course content', 'fa-folder-open'],
        'schedule' => ['fild_5', 'Class schedule', 'fa-calendar-alt'],
        'live' => ['fild_9', 'Live class', 'fa-video'],
        'discussion' => ['fild_6', 'Discussion group', 'fa-comments'],
    ];
@endphp
@section('content')
    @include('admin.inc.flash')
    @include('admin.student_info._head')

    @if($enrolments->isEmpty())
        <section class="ad-card">
            @include('admin.components.empty-state', ['icon' => 'fa-link', 'title' => 'No approved enrolment', 'text' => 'Links appear here once an enrolment is approved.'])
        </section>
    @endif

    @foreach($enrolments as $e)
        @php($open = in_array($e->state, ['active', 'expiring'], true))
        <section class="ad-card {{ $open ? '' : 'ad-card--muted' }}" aria-labelledby="acc-{{ $e->id }}">
            <div class="ad-card__head">
                <h2 class="ad-card__title" id="acc-{{ $e->id }}">{{ $e->plan ?: 'Batch #' . $e->batch_id }}</h2>
                <span class="ad-cell-sub tabular">
                    @if($open)until {{ $day($e->subscription_end) }} · {{ $e->days_left }} {{ str_plural('day', $e->days_left) }} left
                    @elseif($day($e->subscription_end))ended {{ $day($e->subscription_end) }}@endif
                </span>
                @include('admin.components.chip', ['tone' => $states[$e->state][0], 'label' => $states[$e->state][1]])
            </div>
            @forelse($cards->get($e->batch_id, collect()) as $card)
                <div class="ad-access">
                    <div class="ad-access__card">
                        <span class="ad-cell-main">{{ $card->title ?: 'Course card #' . $card->id }}</span>
                        <a class="ad-cell-sub" href="{{ url('/admin/batchPackage/edit/' . $card->id) }}">Edit links</a>
                    </div>
                    <ul class="ad-access__links">
                        @foreach($kinds as $key => $k)
                            @php($link = trim((string) $card->{$k[0]}))
                            <li class="{{ $focus === $key ? 'is-focus' : '' }}">
                                <i class="fas {{ $k[2] }}" aria-hidden="true"></i>
                                <span class="ad-access__label">{{ $k[1] }}</span>
                                @if($link !== '' && $link !== '#')
                                    <a href="{{ $link }}" target="_blank" rel="noopener noreferrer" class="ad-access__url" title="{{ $link }}">{{ preg_replace('#^https?://(www\.)?#', '', $link) }}</a>
                                @else
                                    <span class="ad-zero">Not set</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <div class="ad-card__body ad-cell-sub">No course card uses this batch, so the student has no links for it.</div>
            @endforelse
        </section>
    @endforeach
@endsection
