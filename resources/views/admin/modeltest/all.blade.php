@extends('layouts.admin')
{{-- Exams (model tests): filters, counts of questions and attempts, batches. An exam that has been taken can't be deleted. --}}
@php
    $base = array_filter(['q' => $q, 'batch' => $batch, 'type' => $type, 'pattern' => $pattern]);
    $fmt = function ($v) { return $v === null || $v === '' ? '—' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); };
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Exams',
        'sub' => number_format($model->total()) . ' ' . str_plural('exam', $model->total()) . ($base ? ' (filtered)' : ''),
    ])
        <a href="{{ url('/admin/student/result') }}" class="btn btn-secondary btn-sm">All results</a>
        <a href="{{ url('/admin/add/model') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add exam</a>
    @endcomponent

    @include('admin.inc.flash')

    <nav class="ad-tabs" aria-label="Exam visibility">
        <a href="{{ url('/admin/all/model') . ($base ? '?' . http_build_query($base) : '') }}" @if($show === 'shown') aria-current="page" @endif>Shown to students <span class="ad-tabs__n">{{ number_format((int) $visibleCounts->shown) }}</span></a>
        <a href="{{ url('/admin/all/model') . '?' . http_build_query($base + ['show' => 'hidden']) }}" @if($show === 'hidden') aria-current="page" @endif>Hidden <span class="ad-tabs__n">{{ number_format((int) $visibleCounts->hidden) }}</span></a>
    </nav>

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/all/model') }}">
            @if($show === 'hidden')<input type="hidden" name="show" value="hidden">@endif
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Exam</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="Name or ID">
            </div>
            <div class="ad-filters__field">
                <label for="f-batch">Batch</label>
                <select id="f-batch" name="batch" class="form-control">
                    <option value="">All batches</option>
                    @foreach($currentBatches as $b)
                        <option value="{{ $b->id }}" @if($batch == $b->id) selected @endif>{{ $b->plan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-type">Access</label>
                <select id="f-type" name="type" class="form-control">
                    <option value="">Any</option>
                    <option value="Premium" @if($type === 'Premium') selected @endif>Premium</option>
                    <option value="Free" @if($type === 'Free') selected @endif>Free</option>
                    <option value="none" @if($type === 'none') selected @endif>Not set</option>
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-pattern">Pattern</label>
                <select id="f-pattern" name="pattern" class="form-control">
                    <option value="">Any</option>
                    @foreach($patterns as $p)
                        <option value="{{ $p }}" @if($pattern === $p) selected @endif>{{ $p }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if($base)<a href="{{ url('/admin/all/model') }}" class="btn btn-secondary">Clear</a>@endif
            </div>
        </form>

        @if($model->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-clipboard-check', 'title' => 'No exams match'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Exam</th>
                        <th>Batches</th>
                        <th class="num">Marks · min</th>
                        <th class="num">Questions</th>
                        <th class="num">Attempts</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($model as $m)
                        @php($mb = $examBatches[$m->id] ?? collect())
                        <tr>
                            <td>
                                <span class="ad-cell-main">{{ $m->name }}</span>
                                <div class="ad-cell-sub">#{{ $m->id }} · {{ $m->exam_pattern ?: 'Regular Exam' }}
                                    @if($m->exam_type === 'Free') · @include('admin.components.chip', ['tone' => 'info', 'label' => 'Free'])
                                    @elseif($m->exam_type !== 'Premium') · <span class="ad-warn-text" title="exam_type is not Premium or Free">Access not set</span>@endif
                                </div>
                            </td>
                            <td>
                                @if($mb->isEmpty())
                                    <span class="ad-warn-text">None</span>
                                @else
                                    @foreach($mb->take(2) as $x)
                                        <div class="ad-nowrap">{{ $batchNames[$x->membershipe_id] ?? 'Batch #' . $x->membershipe_id }}</div>
                                    @endforeach
                                    @if($mb->count() > 2)<div class="ad-cell-sub" title="{{ $mb->slice(2)->map(function ($x) use ($batchNames) { return $batchNames[$x->membershipe_id] ?? '#' . $x->membershipe_id; })->implode(', ') }}">+{{ $mb->count() - 2 }} more</div>@endif
                                @endif
                            </td>
                            <td class="num tabular ad-nowrap">{{ $fmt($m->exam_in_minutes) }} · {{ $fmt($m->ex_time) }}</td>
                            <td class="num">
                                <a href="{{ url('/admin/questions/' . $m->id) }}" @if(!$m->questions) class="ad-warn-text" title="No questions yet" @endif>{{ number_format($m->questions) }}</a>
                            </td>
                            <td class="num">
                                @if($m->attempts)<a href="{{ route('admin.point_lint', $m->id) }}">{{ number_format($m->attempts) }}</a>
                                @else<span class="ad-zero">0</span>@endif
                            </td>
                            <td class="ad-col-actions">
                                <a href="{{ url('/admin/edit/modeltest/' . $m->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                <div class="dropdown d-inline-block">
                                    <button type="button" class="btn btn-secondary btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">More</button>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <a class="dropdown-item" href="{{ url('/admin/questions/' . $m->id) }}">Questions</a>
                                        <a class="dropdown-item" href="{{ url('/admin/view/' . $m->id) }}">Preview</a>
                                        <a class="dropdown-item" href="{{ url('/admin/solve/' . $m->id) }}">Solve sheet</a>
                                        <a class="dropdown-item" href="{{ route('admin.point_lint', $m->id) }}">Results</a>
                                        <div class="dropdown-divider"></div>
                                        @if($show === 'hidden')
                                            <a class="dropdown-item" data-post href="{{ url('/admin/visibility/model/' . $m->id) }}?visible=1">Show to students</a>
                                        @else
                                            <a class="dropdown-item" data-post data-confirm="Hide “{{ $m->name }}” from students? It leaves their exam lists and can't be started. Results and solve sheets of past attempts stay, and you can show it again any time." data-confirm-label="Hide"
                                               href="{{ url('/admin/visibility/model/' . $m->id) }}?visible=0">Hide from students</a>
                                        @endif
                                        @if(!$m->attempts)
                                            <div class="dropdown-divider"></div>
                                            <a class="dropdown-item text-danger" data-post data-confirm="Delete “{{ $m->name }}”? Nobody has taken it yet. Its {{ $m->questions }} questions stay in the database." data-confirm-label="Delete"
                                               href="{{ url('/admin/delete/modeltest/' . $m->id) }}">Delete</a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($model->hasPages())
            <div class="ad-pager">
                <span class="tabular">{{ number_format($model->firstItem()) }}–{{ number_format($model->lastItem()) }} of {{ number_format($model->total()) }}</span>
                {{ $model->links() }}
            </div>
        @endif
    </div>
@endsection
