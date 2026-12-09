@extends('layouts.admin')
{{-- Question bank topics, grouped by subject and chapter. A topic with questions can't be deleted; it can be hidden from students. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Question bank',
        'sub' => number_format($model->count()) . ' ' . str_plural('topic', $model->count()) . ' · ' . number_format($model->sum('questions')) . ' questions',
    ])
        <a href="{{ url('/admin/add/question_bank_topic') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add topic</a>
    @endcomponent

    @include('admin.inc.flash')

    <nav class="ad-tabs" aria-label="Topic visibility">
        <a href="{{ url('/admin/question_bank') }}" @if($show === 'shown') aria-current="page" @endif>Shown to students <span class="ad-tabs__n">{{ number_format((int) $visibleCounts->shown) }}</span></a>
        <a href="{{ url('/admin/question_bank') }}?show=hidden" @if($show === 'hidden') aria-current="page" @endif>Hidden <span class="ad-tabs__n">{{ number_format((int) $visibleCounts->hidden) }}</span></a>
    </nav>

    <div class="ad-card">
        @if($model->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-database', 'title' => $show === 'hidden' ? 'No hidden topics' : 'No topics yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Topic</th>
                        <th>Subject · chapter</th>
                        <th class="num">Questions</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($model as $t)
                        <tr>
                            <td><span class="ad-cell-main">{{ $t->name }}</span><div class="ad-cell-sub">#{{ $t->id }}@if($t->type) · {{ $t->type }}@endif</div></td>
                            <td>{{ $t->subject ? str_replace('_', ' ', $t->subject) : '—' }}<div class="ad-cell-sub">{{ $t->chapter ?: '' }}</div></td>
                            <td class="num"><a href="{{ url('/admin/question_bank_questions/' . $t->id) }}" @if(!$t->questions) class="ad-warn-text" @endif>{{ number_format($t->questions) }}</a></td>
                            <td class="ad-col-actions">
                                <a href="{{ url('/admin/question_bank_questions/' . $t->id) }}" class="btn btn-secondary btn-sm">Questions</a>
                                <a href="{{ url('/admin/edit/question_bank_topic/' . $t->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                <a href="{{ url('/admin/solve/question_bank_topic/' . $t->id) }}" class="btn btn-secondary btn-sm">Solve sheet</a>
                                @if($show === 'hidden')
                                    <a data-post href="{{ url('/admin/visibility/question_bank_topic/' . $t->id) }}?visible=1" class="btn btn-secondary btn-sm">Show</a>
                                @else
                                    <a data-post data-confirm="Hide the topic “{{ $t->name }}” from students? Its {{ number_format($t->questions) }} questions are kept, and you can show it again any time." data-confirm-label="Hide"
                                       href="{{ url('/admin/visibility/question_bank_topic/' . $t->id) }}?visible=0" class="btn btn-secondary btn-sm">Hide</a>
                                @endif
                                @if(!$t->questions)
                                    <a data-post data-confirm="Delete the empty topic “{{ $t->name }}”?" data-confirm-label="Delete"
                                       href="{{ url('/admin/delete/question_bank_topic/' . $t->id) }}" class="btn btn-secondary btn-sm">Delete</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
