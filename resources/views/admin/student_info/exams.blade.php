@extends('layouts.admin')
{{-- Exams: how many model tests each active batch offers, and every result the student has (newest first). --}}
@php
    $day = function ($v) { return $v && strpos((string) $v, '0000') !== 0 && ($d = \Carbon\Carbon::parse($v)) && $d->year >= 2000 ? $d->format('j M Y, g:i a') : null; };
    $num = function ($v) { return $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); };
@endphp
@section('content')
    @include('admin.inc.flash')
    @include('admin.student_info._head')

    <section class="ad-card" aria-labelledby="ex-offer">
        <div class="ad-card__head"><h2 class="ad-card__title" id="ex-offer">Available now</h2></div>
        @if($active->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-clipboard-list', 'title' => 'No active subscription', 'text' => 'Batch exams open while a subscription runs.'])
        @else
            <dl class="ad-dl">
                @foreach($active as $e)
                    @php($n = (int) ($offered[$e->batch_id] ?? 0))
                    <dt>{{ $e->plan ?: 'Batch #' . $e->batch_id }}</dt>
                    <dd class="tabular">{{ $n }} {{ str_plural('exam', $n) }}</dd>
                @endforeach
            </dl>
        @endif
    </section>

    <section class="ad-card" aria-labelledby="ex-res">
        <div class="ad-card__head">
            <h2 class="ad-card__title" id="ex-res">Results</h2>
            <span class="ad-cell-sub tabular">{{ number_format($results->total()) }}</span>
        </div>
        @if($results->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-poll', 'title' => 'No exam taken yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th style="min-width: 220px">Exam</th>
                        <th>Taken</th>
                        <th class="num">Score</th>
                        <th class="num">%</th>
                        <th class="num" title="Right · wrong · unanswered">R · W · U</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($results as $r)
                        <tr>
                            <td>
                                <span class="ad-cell-main">{{ $r->exam_name ?: 'Exam #' . $r->modeltest_id }}</span>
                                <div class="ad-cell-sub">{{ $r->exam_pattern ?: '—' }}@if((int) $r->status !== 1) · not counted @endif</div>
                            </td>
                            <td class="tabular ad-nowrap">{{ $day($r->created_at) ?: '—' }}</td>
                            <td class="num">{{ $num($r->point) }}@if($r->marks)<div class="ad-cell-sub">of {{ $r->marks }}</div>@endif</td>
                            <td class="num">{{ $r->percentage === null ? '—' : $num($r->percentage) }}</td>
                            <td class="num ad-nowrap">{{ (int) $r->right_answers }} · {{ (int) $r->wrong_answers }} · {{ (int) $r->unanswered_questions }}</td>
                            <td class="ad-nowrap"><a class="btn btn-secondary btn-sm" href="{{ route('admin.point_lint', $r->modeltest_id) }}">All results</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($results->hasPages())<div class="ad-card__foot">{{ $results->links() }}</div>@endif
        @endif
    </section>
@endsection
