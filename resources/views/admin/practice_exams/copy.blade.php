@extends('layouts.admin')
{{-- Copy questions into a practice exam from an exam or from the question bank. Copies are independent of the originals. --}}
@php($letters = range('A', 'Z'))
@section('content')
    @component('admin.components.page-header', ['title' => 'Copy questions', 'sub' => 'Into ' . str_limit($exam->title, 70)])
        <a href="{{ route('admin.practice-exams.questions', $exam->id) }}" class="btn btn-secondary btn-sm">Back to questions</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    <nav class="ad-tabs" aria-label="Copy from">
        <a href="{{ route('admin.practice-exams.copy', $exam->id) }}" @if($source === 'exam') aria-current="page" @endif>From an exam</a>
        <a href="{{ route('admin.practice-exams.copy', [$exam->id, 'from' => 'bank']) }}" @if($source === 'bank') aria-current="page" @endif>From the question bank</a>
    </nav>

    @if($source === 'exam' && !$picked)
        <section class="ad-card">
            <form class="ad-filters" method="get" action="{{ route('admin.practice-exams.copy', $exam->id) }}">
                <div class="ad-filters__field ad-filters__field--grow">
                    <label for="cp-find">Exam</label>
                    <input id="cp-find" type="search" name="find" class="form-control" value="{{ $find }}" placeholder="Exam name or number" autofocus>
                </div>
                <div class="ad-filters__actions"><button type="submit" class="btn btn-primary">Find</button></div>
            </form>
            @if($exams->isEmpty())
                @include('admin.components.empty-state', ['icon' => 'fa-search', 'title' => 'No exam with questions matches'])
            @else
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <thead><tr><th>#</th><th>Exam</th><th>Questions</th><th class="ad-col-actions"><span class="sr-only">Choose</span></th></tr></thead>
                        <tbody>
                        @foreach($exams as $m)
                            <tr><td class="tabular">{{ $m->id }}</td>
                                <td>{{ $m->name }}<div class="ad-cell-sub">{{ $m->exam_pattern }}@unless((int) $m->status) · hidden @endunless</div></td>
                                <td class="tabular">{{ $m->questions }}</td>
                                <td class="ad-col-actions"><a class="btn btn-secondary btn-sm" href="{{ route('admin.practice-exams.copy', [$exam->id, 'exam' => $m->id]) }}">Choose questions</a></td></tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="ad-cell-sub px-3">Newest 40 shown. Search by name to find older exams.</p>
            @endif
        </section>
    @else
        <section class="ad-card">
            @if($source === 'bank')
                <form class="ad-filters" method="get" action="{{ route('admin.practice-exams.copy', $exam->id) }}">
                    <input type="hidden" name="from" value="bank">
                    <div class="ad-filters__field">
                        <label for="cp-subject">Subject</label>
                        <select id="cp-subject" name="subject" class="form-control">
                            <option value="">All subjects</option>
                            @foreach($subjects as $sid => $name)<option value="{{ $sid }}" @if($subject === (int) $sid) selected @endif>{{ str_replace('_', ' ', $name) }}</option>@endforeach
                        </select>
                    </div>
                    <div class="ad-filters__field">
                        <label for="cp-chapter">Chapter</label>
                        <select id="cp-chapter" name="chapter" class="form-control">
                            <option value="">All chapters</option>
                            @foreach($chapters as $c)@if(!$subject || (int) $c->cat_id === $subject)<option value="{{ $c->id }}" @if($chapter === (int) $c->id) selected @endif>{{ $c->name }}</option>@endif @endforeach
                        </select>
                    </div>
                    <div class="ad-filters__actions"><button type="submit" class="btn btn-primary">Show</button></div>
                </form>
            @else
                <div class="ad-card__body d-flex justify-content-between flex-wrap" style="gap:8px">
                    <div><strong>{{ $picked->name }}</strong> <span class="ad-cell-sub">#{{ $picked->id }} · {{ $list->count() }} {{ str_plural('question', $list->count()) }}</span></div>
                    <a href="{{ route('admin.practice-exams.copy', $exam->id) }}">Choose another exam</a>
                </div>
            @endif

            @if($list->isEmpty())
                @include('admin.components.empty-state', ['icon' => 'fa-question-circle', 'title' => 'No questions here'])
            @else
                <form method="post" action="{{ route('admin.practice-exams.copy.store', $exam->id) }}" data-cp-form>
                    @csrf
                    <input type="hidden" name="from" value="{{ $source }}">
                    <div class="ad-card__body cp-bar">
                        <label class="mb-0"><input type="checkbox" data-cp-all> Tick all not yet copied</label>
                        <span class="ad-cell-sub"><span data-cp-n>0</span> ticked</span>
                        <button type="submit" class="btn btn-primary btn-sm">Copy ticked questions</button>
                    </div>
                    <ol class="cp-list">
                        @foreach($list as $i => $q)
                            @php($opts = $options[$q->id] ?? collect())
                            <li class="cp-q {{ $q->copied ? 'is-copied' : '' }}">
                                <label class="cp-q__pick">
                                    <input type="checkbox" name="ids[]" value="{{ $q->id }}" @if($q->copied) disabled @endif data-cp-box>
                                    <span class="sr-only">Copy question {{ $i + 1 }}</span>
                                </label>
                                <div class="cp-q__body">
                                    <div class="d-flex" style="gap:8px">
                                        <span class="tabular ad-cell-sub">{{ $i + 1 }}.</span>
                                        <div class="ad-rich" style="flex:1">{!! \App\Support\RichText::question($q->question) !!}</div>
                                        @include('admin.components.chip', (int) $q->is_multi === 1 ? ['tone' => 'neutral', 'label' => 'MCQ'] : ['tone' => 'info', 'label' => 'SBA'])
                                        @if($q->copied)@include('admin.components.chip', ['tone' => 'success', 'label' => 'Copied'])@endif
                                    </div>
                                    <ul class="cp-opts">
                                        @foreach($opts as $k => $o)
                                            <li class="{{ (int) $o->correct_or_not ? 'is-correct' : '' }}"><span class="ad-cell-sub">{{ $letters[$k] ?? '•' }}.</span> {!! \App\Support\RichText::option($o->option) !!}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </form>
            @endif
        </section>
    @endif

    <style>
        .cp-bar { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; border-bottom: 1px solid #e3e8ef; position: sticky; top: 0; background: #fff; z-index: 2; }
        .cp-list { list-style: none; margin: 0; padding: 0; }
        .cp-q { display: flex; gap: 12px; padding: 12px 18px; border-bottom: 1px solid #eef2f6; }
        .cp-q.is-copied { opacity: .6; }
        .cp-q__pick { padding-top: 3px; margin: 0; }
        .cp-q__body { flex: 1; min-width: 0; }
        .cp-opts { list-style: none; padding: 0; margin: 6px 0 0 22px; font-size: 14px; }
        .cp-opts li.is-correct { color: #067647; font-weight: 600; }
    </style>
@endsection

@section('admin_js')
<script>
(function () {
    var form = document.querySelector('[data-cp-form]');
    if (!form) return;
    var boxes = form.querySelectorAll('[data-cp-box]:not([disabled])'), n = form.querySelector('[data-cp-n]'), all = form.querySelector('[data-cp-all]');
    function count() { n.textContent = form.querySelectorAll('[data-cp-box]:checked').length; }
    all.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = all.checked; }); count(); });
    form.addEventListener('change', function (e) { if (e.target.matches('[data-cp-box]')) count(); });
})();
</script>
@endsection
