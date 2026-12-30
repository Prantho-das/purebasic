@extends('layouts.admin')
{{-- Every submitted attempt of one practice exam. --}}
@php($PE = \App\Support\PracticeExams::class)
@section('content')
    @component('admin.components.page-header', ['title' => 'Results', 'sub' => str_limit($exam->title, 80)])
        <a href="{{ route('admin.practice-exams.questions', $exam->id) }}" class="btn btn-secondary btn-sm">Questions</a>
        <a href="{{ route('admin.practice-exams.edit', $exam->id) }}" class="btn btn-secondary btn-sm">Settings</a>
    @endcomponent

    <div class="ad-kpis mb-3">
        @include('admin.components.kpi', ['label' => 'Attempts', 'value' => number_format($stats['attempts'])])
        @include('admin.components.kpi', ['label' => 'Students', 'value' => number_format($stats['students'])])
        @include('admin.components.kpi', ['label' => 'Average', 'value' => $stats['average'] !== null ? round($stats['average'], 1) . '%' : '—'])
        @include('admin.components.kpi', ['label' => 'Best', 'value' => $stats['best'] !== null ? $PE::num($stats['best']) . '%' : '—'])
    </div>
    @if($stats['running'])<p class="ad-cell-sub">{{ $stats['running'] }} {{ str_plural('attempt', $stats['running']) }} in progress now.</p>@endif

    <section class="ad-card">
        @if($rows->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-poll', 'title' => 'Nobody has taken it yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>Student</th><th>Score</th><th>Right / wrong</th><th>Blank</th><th>Time taken</th><th>Submitted</th></tr></thead>
                    <tbody>
                    @foreach($rows as $r)
                        <tr>
                            <td><a class="ad-cell-main" href="{{ route('admin.student', $r->student_id) }}">{{ $r->name ?: 'No name' }}</a>
                                <div class="ad-cell-sub tabular">ID {{ trim((string) $r->sid) !== '' ? $r->sid : sprintf('%06d', $r->student_id) }}</div></td>
                            <td class="tabular ad-nowrap"><strong>{{ $PE::num($r->score) }}</strong> / {{ $PE::num($r->total_marks) }}
                                <div class="ad-cell-sub">{{ $PE::num($r->percentage) }}%
                                    @if($r->passed !== null) · <span class="{{ $r->passed ? 'text-success' : 'text-danger' }}">{{ $r->passed ? 'Passed' : 'Not passed' }}</span>@endif</div></td>
                            <td class="ad-cell-sub ad-nowrap">SBA {{ $r->sba_right }} / {{ $r->sba_wrong }}<br>MCQ options {{ $r->mcq_right }} / {{ $r->mcq_wrong }}</td>
                            <td class="tabular">{{ $r->unanswered }}</td>
                            <td class="ad-nowrap">{{ $PE::durationText($r) }}@if($r->timed_out)<div class="ad-cell-sub">time ran out</div>@endif</td>
                            <td class="ad-nowrap">{{ \Carbon\Carbon::parse($r->submitted_at)->format('j M Y, g:i A') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($rows->hasPages())<div class="ad-pager">{{ $rows->links() }}</div>@endif
        @endif
    </section>
@endsection
