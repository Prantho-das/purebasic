@extends('layouts.admin')
{{-- Admin → Learning → Practice exams (App\Support\PracticeExams). --}}
@php($PE = \App\Support\PracticeExams::class)
@section('content')
    @component('admin.components.page-header', ['title' => 'Practice exams',
        'sub' => 'Timed practice by subject and chapter, with negative marks. Students may take each one as often as they like.'])
        <a href="{{ route('admin.practice-exams.create', $subject ? ['subject' => $subject] : []) }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> New practice exam</a>
    @endcomponent

    @include('admin.inc.flash')
    <p class="ad-cell-sub">Students find them at <a href="{{ url('/practice-exams') }}" target="_blank" rel="noopener">{{ url('/practice-exams') }}</a> (also linked from their profile). Add it to the header menu in Website content → Menus if you like.</p>

    <section class="ad-card">
        <form class="ad-filters" method="get" action="{{ route('admin.practice-exams.index') }}">
            <div class="ad-filters__field">
                <label for="pe-subject">Subject</label>
                <select id="pe-subject" name="subject" class="form-control">
                    <option value="">All subjects</option>
                    @foreach($subjects as $sid => $name)<option value="{{ $sid }}" @if($subject === (int) $sid) selected @endif>{{ str_replace('_', ' ', $name) }}</option>@endforeach
                </select>
            </div>
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="pe-q">Name</label>
                <input id="pe-q" type="search" name="q" class="form-control" value="{{ $q }}" placeholder="Find a practice exam">
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Find</button>
                @if($subject || $q !== '')<a class="btn btn-secondary" href="{{ route('admin.practice-exams.index') }}">Clear</a>@endif
            </div>
        </form>

        @if($exams->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-stopwatch', 'title' => $subject || $q !== '' ? 'Nothing matches' : 'No practice exams yet',
                'text' => $subject || $q !== '' ? null : 'Create one: choose its subject and chapter, the time and the marks, then add questions.'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>Practice exam</th><th>Subject / chapter</th><th>Questions</th><th>Time</th><th>Marks</th><th>Taken</th><th>Status</th><th class="ad-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                    @foreach($exams as $e)
                        @php($n = (int) ($questions[$e->id] ?? 0))
                        <tr>
                            <td style="max-width:280px"><a class="ad-cell-main" href="{{ route('admin.practice-exams.questions', $e->id) }}">{{ $e->title }}</a>
                                <div class="ad-cell-sub">{{ $e->access === 'batches' ? 'Chosen batches' : 'All students' }}</div></td>
                            <td style="max-width:220px">{{ $e->subject_name ? str_replace('_', ' ', $e->subject_name) : 'General' }}@if($e->chapter_name)<div class="ad-cell-sub">{{ $e->chapter_name }}</div>@endif</td>
                            <td class="tabular">{{ $n }}</td>
                            <td class="tabular ad-nowrap">{{ $e->duration_minutes }} min</td>
                            <td class="ad-nowrap ad-cell-sub">SBA +{{ $PE::num($e->sba_mark) }} / −{{ $PE::num($e->sba_negative) }}<br>MCQ +{{ $PE::num($e->mcq_mark) }} / −{{ $PE::num($e->mcq_negative) }}</td>
                            <td class="tabular"><a href="{{ route('admin.practice-exams.results', $e->id) }}">{{ number_format((int) ($attempts[$e->id] ?? 0)) }}</a></td>
                            <td>
                                @if(!(int) $e->is_active)
                                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Closed'])
                                @elseif(!$n)
                                    @include('admin.components.chip', ['tone' => 'warning', 'label' => 'No questions'])
                                @else
                                    @include('admin.components.chip', ['tone' => 'success', 'label' => 'Open'])
                                @endif
                            </td>
                            <td class="ad-col-actions ad-nowrap">
                                <a href="{{ route('admin.practice-exams.questions', $e->id) }}" class="btn btn-secondary btn-sm">Questions</a>
                                <a href="{{ route('admin.practice-exams.edit', $e->id) }}" class="btn btn-secondary btn-sm">Settings</a>
                                <form method="post" action="{{ route('admin.practice-exams.toggle', $e->id) }}" class="d-inline">@csrf
                                    <button class="btn btn-secondary btn-sm">{{ (int) $e->is_active ? 'Close' : 'Open' }}</button></form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($exams->hasPages())<div class="ad-pager">{{ $exams->links() }}</div>@endif
        @endif
    </section>
@endsection
