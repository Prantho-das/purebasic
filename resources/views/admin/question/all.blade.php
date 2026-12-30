@extends('layouts.admin')
{{-- Questions of one exam with their options; correct options are marked. --}}
@php
    $letters = range('A', 'Z');
    // $ctx (question bank) or the exam defaults
    $ctx = $ctx ?? [
        'title' => $exam->name, 'meta' => $exam->exam_in_minutes ? $exam->exam_in_minutes . ' marks' : null,
        'settings' => url('/admin/edit/modeltest/' . $exam->id), 'add' => url('/admin/add/questions/' . $exam->id),
        'edit' => url('/admin/edit/questions') . '/', 'delete' => url('/admin/delete/questions') . '/',
        'taken_note' => "Students have taken this exam. Questions can be reworded and options added, but not deleted: their answers point to them. Changing a correct answer doesn't re-mark past results.",
    ];
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Questions',
        'sub' => str_limit($ctx['title'], 70) . ' · ' . number_format($question->count()) . ' ' . str_plural('question', $question->count()) . ($ctx['meta'] ? ' · ' . $ctx['meta'] : ''),
    ])
        <a href="{{ $ctx['settings'] }}" class="btn btn-secondary btn-sm">Settings</a>
        @if(!empty($ctx['copy']))<a href="{{ $ctx['copy'] }}" class="btn btn-secondary btn-sm"><i class="fas fa-copy mr-1" aria-hidden="true"></i>Copy questions</a>@endif
        <a href="{{ $ctx['add'] }}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Add question</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($taken)
        <div class="alert alert-warning" role="status">{{ $ctx['taken_note'] }}</div>
    @endif

    @if($question->isEmpty())
        <div class="ad-card">
            @include('admin.components.empty-state', ['icon' => 'fa-question-circle', 'title' => 'No questions yet'])
        </div>
    @else
        <ol class="ad-qlist">
            @foreach($question as $i => $q)
                @php($opts = $options[$q->id] ?? collect())
                <li class="ad-card ad-q" id="q{{ $q->id }}">
                    <div class="ad-q__head">
                        <span class="ad-q__n tabular">{{ $i + 1 }}</span>
                        <div class="ad-q__text ad-rich">{!! \App\Support\RichText::question($q->question) !!}</div>
                        @if(!empty($q->is_free))@include('admin.components.chip', ['tone' => 'success', 'label' => 'Free'])@endif
                        @include('admin.components.chip', $q->is_multi ? ['tone' => 'neutral', 'label' => 'MCQ'] : ['tone' => 'info', 'label' => 'SBA'])
                    </div>
                    <ul class="ad-q__opts">
                        @foreach($opts as $k => $o)
                            <li class="{{ $o->correct_or_not ? 'is-correct' : '' }}">
                                <span class="ad-q__letter">{{ $letters[$k] ?? '•' }}</span> {!! \App\Support\RichText::option($o->option) !!}
                                @if($o->correct_or_not)<span class="sr-only">(correct)</span><i class="fas fa-check" aria-hidden="true"></i>@endif
                            </li>
                        @endforeach
                        @if($opts->isEmpty())<li class="ad-warn-text">No options</li>@endif
                    </ul>
                    <div class="ad-q__actions">
                        @if($q->detailss || $q->solve_link)<span class="ad-cell-sub mr-auto"><i class="fas fa-lightbulb mr-1" aria-hidden="true"></i>Has an explanation</span>@endif
                        <a href="{{ $ctx['edit'] . $q->id }}" class="btn btn-secondary btn-sm">Edit</a>
                        @unless($taken)
                            <a data-post data-confirm="Delete question {{ $i + 1 }} and its options?" data-confirm-label="Delete"
                               href="{{ $ctx['delete'] . $q->id }}" class="btn btn-secondary btn-sm" title="Delete">
                                <i class="fas fa-trash-alt" aria-hidden="true"></i><span class="sr-only">Delete</span></a>
                        @endunless
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
@endsection
