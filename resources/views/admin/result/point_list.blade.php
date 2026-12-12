@extends('layouts.admin')
{{-- One exam: summary and ranked attempts (highest score first). --}}
@php $fmt = function ($v) { return $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 1), '0'), '.'); }; @endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $m->name,
        'sub' => '#' . $m->id . ' · ' . ($m->exam_pattern ?: 'Exam') . ($batches->isNotEmpty() ? ' · ' . $batches->implode(', ') : ''),
    ])
        <a href="{{ url('/admin/questions/' . $m->id) }}" class="btn btn-secondary btn-sm">Questions</a>
        <a href="{{ url('/admin/student/result') . '?exam=' . $m->id }}" class="btn btn-secondary btn-sm">By date</a>
    @endcomponent

    <div class="ad-kpis">
        @include('admin.components.kpi', ['label' => 'Attempts', 'value' => number_format($summary->n), 'base' => number_format($summary->students) . ' ' . str_plural('student', $summary->students), 'icon' => 'fa-user-edit'])
        @include('admin.components.kpi', ['label' => 'Average score', 'value' => $summary->n ? $fmt($summary->avg_point) : null, 'base' => 'of ' . $fmt($m->exam_in_minutes) . ' marks', 'icon' => 'fa-equals'])
        @include('admin.components.kpi', ['label' => 'Highest score', 'value' => $summary->n ? $fmt($summary->max_point) : null, 'base' => 'of ' . $fmt($m->exam_in_minutes) . ' marks', 'icon' => 'fa-trophy'])
    </div>

    @php
        $groupUrl = function ($d, $c) use ($m) {
            return route('admin.point_lint', $m->id) . (($d || $c) ? '?' . http_build_query(array_filter(['discipline' => $d, 'candidate' => $c])) : '');
        };
    @endphp
    @if($disciplines->isNotEmpty())
        <nav class="ad-tabs" aria-label="Discipline">
            <a href="{{ $groupUrl(null, $candidate) }}" @if(!$discipline) aria-current="page" @endif>All</a>
            @foreach($disciplines as $d)
                <a href="{{ $groupUrl($d->name, $candidate) }}" @if($discipline === $d->name) aria-current="page" @endif>{{ $d->name }} <span class="ad-tabs__n">{{ number_format($d->n) }}</span></a>
            @endforeach
        </nav>
    @endif

    <div class="ad-card">
        @if($candidates->isNotEmpty())
            <div class="pl-groupbar">
                <span class="ad-cell-sub">Candidates</span>
                <div class="ad-seg" role="group" aria-label="Candidate type">
                    <a href="{{ $groupUrl($discipline, null) }}" @if(!$candidate) aria-current="page" @endif>All</a>
                    @foreach($candidates as $c)
                        <a href="{{ $groupUrl($discipline, $c->name) }}" @if($candidate === $c->name) aria-current="page" @endif>{{ $c->name }}</a>
                    @endforeach
                </div>
                @if($byGroupMark)<span class="ad-cell-sub">Ranked by the discipline mark, as on the students' discipline list.</span>@endif
            </div>
        @endif
        @if($rows->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-poll', 'title' => 'No one has taken this exam yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th class="num" style="width:1%">Rank</th>
                        <th>Student</th>
                        <th>Taken</th>
                        @if($disciplines->isNotEmpty() || $candidates->isNotEmpty())<th>Group</th>@endif
                        @if($hasGroupMark)<th class="num" title="point_1: the mark used for the discipline ranking">Discipline mark</th>@endif
                        <th class="num">Score</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $i => $r)
                        <tr>
                            <td class="num tabular">{{ $rows->firstItem() + $i }}</td>
                            <td>
                                <a class="ad-cell-main" href="{{ url('/admin/student_info/' . $r->student_id) }}">{{ $r->student_name ?: 'Student #' . $r->student_id }}</a>
                                <div class="ad-cell-sub tabular">#{{ $r->student_id }}@if($r->student_code) · {{ $r->student_code }}@endif @if($r->mobile) · {{ $r->mobile }}@endif</div>
                            </td>
                            <td class="tabular ad-nowrap">{{ \Carbon\Carbon::parse($r->created_at)->format('j M Y, H:i') }}</td>
                            @if($disciplines->isNotEmpty() || $candidates->isNotEmpty())
                                <td>{{ $r->discipline ?: '—' }}@if($r->candidate_type)<div class="ad-cell-sub">{{ $r->candidate_type }}</div>@endif</td>
                            @endif
                            @if($hasGroupMark)<td class="num tabular">{{ $fmt($r->point_1) }}</td>@endif
                            <td class="num">@include('admin.result._score', ['r' => $r, 'marks' => $m->exam_in_minutes])</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($rows->hasPages())
            <div class="ad-pager">
                <span class="tabular">{{ number_format($rows->firstItem()) }}–{{ number_format($rows->lastItem()) }} of {{ number_format($rows->total()) }}</span>
                {{ $rows->links() }}
            </div>
        @endif
    </div>
@endsection

@section('admin_js')
<style>
    .pl-groupbar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; padding: 12px 20px; border-bottom: 1px solid var(--ad-border); }
    .pl-groupbar .ad-seg a { display: inline-block; padding: 5px 12px; border-radius: 6px; font-size: 13px; font-weight: 500; color: var(--ad-text); text-decoration: none; }
    .pl-groupbar .ad-seg a[aria-current="page"] { background: var(--ad-surface); color: var(--ad-primary); box-shadow: 0 1px 2px rgba(16,24,40,.12); }
</style>
@endsection
