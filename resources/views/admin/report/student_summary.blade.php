@extends('layouts.admin')
{{-- Student summary for one batch: quiz, exam and video marks per student, highest total first. --}}
@php
    $fmt = function ($n) { return rtrim(rtrim(number_format($n, 2), '0'), '.'); };
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Student summary',
        'sub' => $batch ? $batch->plan . ' · ' . number_format($rows->count()) . ' ' . str_plural('student', $rows->count()) : 'Marks per student in one batch',
    ])
    @endcomponent

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ route('report.summary') }}">
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-batch">Batch</label>
                <select id="f-batch" name="batch" class="form-control">
                    <option value="">Choose a batch</option>
                    @foreach($batches as $b)
                        <option value="{{ $b->id }}" @if($batch && $batch->id == $b->id) selected @endif>{{ $b->plan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Show</button>
            </div>
        </form>

        @if(!$batch)
            @include('admin.components.empty-state', ['icon' => 'fa-chart-bar', 'title' => 'Choose a batch'])
        @elseif($rows->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-chart-bar', 'title' => 'No exam taken in this batch yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th class="num">#</th>
                        <th>Student</th>
                        <th>Mobile</th>
                        <th class="num"><abbr title="Exams set as a lecture's quiz in this batch">Quiz</abbr></th>
                        <th class="num"><abbr title="Exams of this batch not tied to a lecture">Exam</abbr></th>
                        <th class="num"><abbr title="2 marks per lecture of this batch watched at least twice">Video</abbr></th>
                        <th class="num">Total</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($rows as $i => $r)
                        <tr>
                            <td class="num tabular ad-cell-sub">{{ $i + 1 }}</td>
                            <td>
                                <a class="ad-cell-main" href="{{ url('/admin/student_info/' . $r->id) }}">{{ $r->name ?: 'Student #' . $r->id }}</a>
                                <div class="ad-cell-sub tabular">#{{ $r->id }}@if($r->code) · {{ $r->code }}@endif</div>
                            </td>
                            <td class="tabular ad-nowrap">{{ $r->mobile ?: '—' }}</td>
                            <td class="num tabular">{{ $fmt($r->quiz) }}</td>
                            <td class="num tabular">{{ $fmt($r->exam) }}</td>
                            <td class="num tabular">{{ $fmt($r->video) }}</td>
                            <td class="num tabular"><strong>{{ $fmt($r->total) }}</strong></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
