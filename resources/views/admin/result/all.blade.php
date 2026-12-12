@extends('layouts.admin')
{{-- Exam results: every attempt (newest first) or grouped by exam, discipline, candidate type, exam type or batch. --}}
@php
    $filtered = $f['q'] !== '' || $f['from'] || $f['to'] || $f['exam'] || $f['batch'] || $f['discipline'] || $f['candidate'] || $f['pattern'];
    $pct = function ($v) { return $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 1), '0'), '.') . '%'; };
    $num = function ($v) { return $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 1), '0'), '.'); };
    $link = function (array $over) use ($f) {
        return url('/admin/student/result') . '?' . http_build_query(array_filter(array_merge($f, $over), function ($v) { return $v !== null && $v !== ''; }));
    };
    // Group key -> the filter that opens the group's attempts.
    $groupFilter = ['exam' => 'exam', 'discipline' => 'discipline', 'candidate' => 'candidate', 'pattern' => 'pattern', 'batch' => 'batch'];
    $count = $view === 'grouped' ? $total : $results->total();
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Results',
        'sub' => number_format($count) . ' ' . str_plural('attempt', $count) . ($examName ? ' · ' . $examName : '') . ($batchName ? ' · ' . $batchName : '') . ($filtered ? ' (filtered)' : ''),
    ])
        @if($f['exam'])<a href="{{ route('admin.point_lint', $f['exam']) }}" class="btn btn-secondary btn-sm">Ranked list for this exam</a>@endif
    @endcomponent

    <nav class="ad-tabs" aria-label="View">
        <a href="{{ $link(['view' => null, 'by' => null]) }}" @if($view === 'attempts') aria-current="page" @endif>All attempts</a>
        @foreach($groupLabels as $k => $label)
            <a href="{{ $link(['view' => 'grouped', 'by' => $k]) }}" @if($view === 'grouped' && $by === $k) aria-current="page" @endif>By {{ strtolower($label) }}</a>
        @endforeach
    </nav>

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/student/result') }}">
            @if($view === 'grouped')<input type="hidden" name="view" value="grouped"><input type="hidden" name="by" value="{{ $by }}">@endif
            @if($f['exam'])<input type="hidden" name="exam" value="{{ $f['exam'] }}">@endif
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Student</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $f['q'] }}" placeholder="ID, name, e-mail or mobile">
            </div>
            <div class="ad-filters__field" style="min-width:200px">
                <label for="f-batch">Batch</label>
                <select id="f-batch" name="batch" class="form-control">
                    <option value="">All batches</option>
                    @foreach($options['batches'] as $b)<option value="{{ $b->id }}" @if($f['batch'] === (int) $b->id) selected @endif>{{ $b->plan }}</option>@endforeach
                </select>
            </div>
            <div class="ad-filters__field" style="min-width:200px">
                <label for="f-discipline">Discipline</label>
                <select id="f-discipline" name="discipline" class="form-control">
                    <option value="">Any</option>
                    @foreach($options['discipline'] as $d)<option value="{{ $d }}" @if($f['discipline'] === $d) selected @endif>{{ $d }}</option>@endforeach
                    <option value="none" @if($f['discipline'] === 'none') selected @endif>Not given</option>
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-candidate">Candidate</label>
                <select id="f-candidate" name="candidate" class="form-control">
                    <option value="">Any</option>
                    @foreach($options['candidate'] as $c)<option value="{{ $c }}" @if($f['candidate'] === $c) selected @endif>{{ $c }}</option>@endforeach
                    <option value="none" @if($f['candidate'] === 'none') selected @endif>Not given</option>
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-pattern">Exam type</label>
                <select id="f-pattern" name="pattern" class="form-control">
                    <option value="">Any</option>
                    @foreach($options['pattern'] as $p)<option value="{{ $p }}" @if($f['pattern'] === $p) selected @endif>{{ $p }}</option>@endforeach
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-from">From</label>
                <input id="f-from" class="form-control" type="date" name="from" value="{{ $f['from'] }}">
            </div>
            <div class="ad-filters__field">
                <label for="f-to">To</label>
                <input id="f-to" class="form-control" type="date" name="to" value="{{ $f['to'] }}">
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if($filtered)<a href="{{ url('/admin/student/result') . ($view === 'grouped' ? '?view=grouped&by=' . $by : '') }}" class="btn btn-secondary">Clear</a>@endif
            </div>
        </form>

        @if($view === 'grouped')
            @if($by === 'batch')
                <p class="ad-cell-sub" style="padding:10px 20px 0;margin:0">An attempt counts in every batch its exam is given to, so batch totals can add up to more than the number of attempts.</p>
            @endif
            @if($groups->isEmpty())
                @include('admin.components.empty-state', ['icon' => 'fa-poll', 'title' => 'No results match'])
            @else
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <thead>
                        <tr>
                            <th>{{ $groupLabels[$by] }}</th>
                            <th class="num">Attempts</th>
                            <th class="num">Students</th>
                            <th class="num" title="{{ $by === 'exam' ? 'Average score' : 'Average score as a share of each exam\'s marks' }}">Average</th>
                            <th class="num" title="Highest score">Best</th>
                            <th class="num" title="Only exams that record pass or fail">Passed / failed</th>
                            <th class="ad-col-actions"><span class="sr-only">Open</span></th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($groups as $g)
                            @php $open = $link(['view' => null, 'by' => null, $groupFilter[$by] => $g->gkey]); @endphp
                            <tr>
                                <td>
                                    <a href="{{ $open }}" class="ad-cell-main">{{ $g->glabel }}</a>
                                    @if($by === 'exam' && $g->last_taken)<div class="ad-cell-sub tabular">Last taken {{ \Carbon\Carbon::parse($g->last_taken)->format('j M Y') }}@if($g->marks) · {{ $num($g->marks) }} marks @endif</div>@endif
                                </td>
                                <td class="num tabular">{{ number_format($g->attempts) }}</td>
                                <td class="num tabular">{{ number_format($g->students) }}</td>
                                @if($by === 'exam')
                                    <td class="num tabular">{{ $num($g->avg_point) }}<div class="ad-cell-sub">{{ $pct($g->avg_pct) }}</div></td>
                                    <td class="num tabular">{{ $num($g->best_point) }}<div class="ad-cell-sub">{{ $pct($g->best_pct) }}</div></td>
                                @else
                                    <td class="num tabular">{{ $pct($g->avg_pct) }}</td>
                                    <td class="num tabular">{{ $pct($g->best_pct) }}</td>
                                @endif
                                <td class="num tabular">@if($g->passed || $g->failed){{ number_format($g->passed) }} / {{ number_format($g->failed) }}@else<span class="text-muted">—</span>@endif</td>
                                <td class="ad-col-actions ad-nowrap">
                                    @if($by === 'exam' && (int) $g->gkey > 0 && $g->marks !== null)
                                        <a href="{{ route('admin.point_lint', $g->gkey) }}" class="btn btn-secondary btn-sm">Ranked list</a>
                                    @endif
                                    <a href="{{ $open }}" class="btn btn-secondary btn-sm">Attempts</a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if($groups->hasPages())
                    <div class="ad-pager">
                        <span class="tabular">{{ number_format($groups->firstItem()) }}–{{ number_format($groups->lastItem()) }} of {{ number_format($groups->total()) }}</span>
                        {{ $groups->links() }}
                    </div>
                @endif
            @endif
        @else
            @if($results->isEmpty())
                @include('admin.components.empty-state', ['icon' => 'fa-poll', 'title' => 'No results match'])
            @else
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <thead>
                        <tr>
                            <th>Student</th>
                            <th>Exam</th>
                            <th>Group</th>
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
                                <td>
                                    @if($r->discipline || $r->candidate_type)
                                        {{ $r->discipline ?: '—' }}
                                        @if($r->candidate_type)<div class="ad-cell-sub">{{ $r->candidate_type }}</div>@endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="tabular ad-nowrap">{{ \Carbon\Carbon::parse($r->created_at)->format('j M Y') }}<div class="ad-cell-sub">{{ \Carbon\Carbon::parse($r->created_at)->format('H:i') }}</div></td>
                                <td class="num">
                                    @include('admin.result._score', ['r' => $r, 'marks' => $r->marks])
                                    @if($r->pass_status)<div class="ad-cell-sub">{{ $r->pass_status }}</div>@endif
                                </td>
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
        @endif
    </div>
@endsection
