@extends('layouts.admin')
{{-- Every exam attempt, newest first; filter by student, exam and date. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Results',
        'sub' => number_format($results->total()) . ' ' . str_plural('attempt', $results->total()) . ($examName ? ' · ' . $examName : '') . (($q !== '' || $from || $to) ? ' (filtered)' : ''),
    ])
        @if($exam)<a href="{{ route('admin.point_lint', $exam) }}" class="btn btn-secondary btn-sm">Ranked list for this exam</a>@endif
    @endcomponent

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/student/result') }}">
            @if($exam)<input type="hidden" name="exam" value="{{ $exam }}">@endif
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Student</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="ID, name, e-mail or mobile">
            </div>
            <div class="ad-filters__field">
                <label for="f-from">From</label>
                <input id="f-from" class="form-control" type="date" name="from" value="{{ $from }}">
            </div>
            <div class="ad-filters__field">
                <label for="f-to">To</label>
                <input id="f-to" class="form-control" type="date" name="to" value="{{ $to }}">
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if($q !== '' || $from || $to || $exam)<a href="{{ url('/admin/student/result') }}" class="btn btn-secondary">Clear</a>@endif
            </div>
        </form>

        @if($results->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-poll', 'title' => 'No results match'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Student</th>
                        <th>Exam</th>
                        <th>Taken</th>
                        <th class="num">Score</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($results as $r)
                        <tr>
                            <td>
                                <a class="ad-cell-main" href="{{ url('/admin/student_info/' . $r->student_id) }}">{{ $r->student_name ?: 'Student #' . $r->student_id }}</a>
                                <div class="ad-cell-sub tabular">#{{ $r->student_id }}@if($r->student_code) · {{ $r->student_code }}@endif</div>
                            </td>
                            <td>@if ($r->exam_name !== null)<a href="{{ route('admin.point_lint', $r->modeltest_id) }}">{{ $r->exam_name }}</a>@else<span class="ad-cell-sub" title="This exam was deleted; the result is kept.">Deleted exam #{{ $r->modeltest_id }}</span>@endif</td>
                            <td class="tabular ad-nowrap">{{ \Carbon\Carbon::parse($r->created_at)->format('j M Y') }}<div class="ad-cell-sub">{{ \Carbon\Carbon::parse($r->created_at)->format('H:i') }}</div></td>
                            <td class="num">@include('admin.result._score', ['r' => $r, 'marks' => $r->marks])</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($results->hasPages())
            <div class="ad-pager">
                <span class="tabular">{{ number_format($results->firstItem()) }}–{{ number_format($results->lastItem()) }} of {{ number_format($results->total()) }}</span>
                {{ $results->links() }}
            </div>
        @endif
    </div>
@endsection
