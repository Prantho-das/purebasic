@extends('layouts.admin')
{{-- One exam: summary and ranked attempts (highest score first). --}}
@php($fmt = function ($v) { return $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 1), '0'), '.'); })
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

    <div class="ad-card">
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
