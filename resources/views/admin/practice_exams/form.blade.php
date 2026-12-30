@extends('layouts.admin')
{{-- New / edit a practice exam: where it sits (subject, chapter), time, marks, who may take it. --}}
@php
    $PE = \App\Support\PracticeExams::class;
    $isNew = !$exam->id;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback d-block">' . e($errors->first($f)) . '</div>' : ''; };
    $v = function ($f) use ($exam) { return old($f, $exam->$f); };
    $chk = function ($f) use ($errors, $exam) { return $errors->any() ? (bool) old($f) : (bool) $exam->$f; };
    $picked = array_map('intval', $errors->any() ? (array) old('batches', []) : $batches);
    $access = $v('access');
@endphp
@section('content')
    @component('admin.components.page-header', ['title' => $isNew ? 'New practice exam' : 'Practice exam settings',
        'sub' => $isNew ? 'Save it, then add questions.' : str_limit($exam->title, 80)])
        @unless($isNew)
            <a href="{{ route('admin.practice-exams.questions', $exam->id) }}" class="btn btn-secondary btn-sm">Questions</a>
            <a href="{{ route('admin.practice-exams.results', $exam->id) }}" class="btn btn-secondary btn-sm">Results</a>
        @endunless
        <a href="{{ route('admin.practice-exams.index') }}" class="btn btn-secondary btn-sm">All practice exams</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif
    @if($taken)
        <div class="alert alert-info" role="status">Students have taken this exam. Changing the marks or time applies to new attempts; past results keep their marks.</div>
    @endif

    <form method="post" action="{{ $isNew ? route('admin.practice-exams.store') : route('admin.practice-exams.update', $exam->id) }}" class="ad-form" novalidate>
        @csrf
        <div class="ad-grid-main">
            <div>
                <section class="ad-card">
                    <div class="ad-card__head"><h2 class="ad-card__title">Exam</h2></div>
                    <div class="ad-card__body">
                        <div class="form-group">
                            <label for="pe-title">Name</label>
                            <input id="pe-title" name="title" maxlength="200" required class="form-control{{ $err('title') }}" value="{{ $v('title') }}" placeholder="e.g. Upper limb – practice 1">
                            {!! $msg('title') !!}
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="pe-subject">Subject</label>
                                <select id="pe-subject" name="subject_id" class="form-control{{ $err('subject_id') }}" data-pe-subject>
                                    <option value="">General (no subject)</option>
                                    @foreach($subjects as $sid => $name)<option value="{{ $sid }}" @if((string) $v('subject_id') === (string) $sid) selected @endif>{{ str_replace('_', ' ', $name) }}</option>@endforeach
                                </select>
                                {!! $msg('subject_id') !!}
                            </div>
                            <div class="form-group col-md-6">
                                <label for="pe-chapter">Chapter <span class="text-muted">(optional)</span></label>
                                <select id="pe-chapter" name="chapter_id" class="form-control{{ $err('chapter_id') }}" data-pe-chapter>
                                    <option value="">Whole subject</option>
                                    @foreach($chapters as $c)
                                        <option value="{{ $c->id }}" data-subject="{{ $c->cat_id }}" @if((string) $v('chapter_id') === (string) $c->id) selected @endif>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                                {!! $msg('chapter_id') !!}
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label for="pe-desc">Instructions for students <span class="text-muted">(optional)</span></label>
                            <textarea id="pe-desc" name="description" rows="3" maxlength="5000" class="form-control{{ $err('description') }}" placeholder="Shown before the student starts.">{{ $v('description') }}</textarea>
                            {!! $msg('description') !!}
                        </div>
                    </div>
                </section>

                <section class="ad-card">
                    <div class="ad-card__head"><h2 class="ad-card__title">Time and marks</h2></div>
                    <div class="ad-card__body">
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="pe-time">Time</label>
                                <div class="input-group">
                                    <input id="pe-time" type="number" name="duration_minutes" min="1" max="600" required class="form-control{{ $err('duration_minutes') }}" value="{{ $v('duration_minutes') }}">
                                    <div class="input-group-append"><span class="input-group-text">min</span></div>
                                </div>
                                {!! $msg('duration_minutes') !!}
                            </div>
                            <div class="form-group col-md-4">
                                <label for="pe-pass">Pass mark <span class="text-muted">(optional)</span></label>
                                <div class="input-group">
                                    <input id="pe-pass" type="number" name="pass_percent" min="1" max="100" class="form-control{{ $err('pass_percent') }}" value="{{ $v('pass_percent') }}" placeholder="none">
                                    <div class="input-group-append"><span class="input-group-text">%</span></div>
                                </div>
                                {!! $msg('pass_percent') !!}
                            </div>
                        </div>
                        <div class="pe-marks">
                            <div>
                                <h3 class="pe-marks__h">SBA <span class="text-muted">(one best answer)</span></h3>
                                <div class="form-row">
                                    <div class="form-group col-6 mb-0">
                                        <label for="pe-sba">Correct answer</label>
                                        <div class="input-group"><div class="input-group-prepend"><span class="input-group-text">+</span></div>
                                            <input id="pe-sba" type="number" name="sba_mark" step="0.01" min="0" max="100" required class="form-control{{ $err('sba_mark') }}" value="{{ $PE::num($v('sba_mark')) }}" data-pe-mark></div>
                                        {!! $msg('sba_mark') !!}
                                    </div>
                                    <div class="form-group col-6 mb-0">
                                        <label for="pe-sban">Wrong answer</label>
                                        <div class="input-group"><div class="input-group-prepend"><span class="input-group-text">−</span></div>
                                            <input id="pe-sban" type="number" name="sba_negative" step="0.01" min="0" max="100" required class="form-control{{ $err('sba_negative') }}" value="{{ $PE::num($v('sba_negative')) }}"></div>
                                        {!! $msg('sba_negative') !!}
                                    </div>
                                </div>
                            </div>
                            <div>
                                <h3 class="pe-marks__h">MCQ <span class="text-muted">(each option true or false)</span></h3>
                                <div class="form-row">
                                    <div class="form-group col-6 mb-0">
                                        <label for="pe-mcq">Each option right</label>
                                        <div class="input-group"><div class="input-group-prepend"><span class="input-group-text">+</span></div>
                                            <input id="pe-mcq" type="number" name="mcq_mark" step="0.01" min="0" max="100" required class="form-control{{ $err('mcq_mark') }}" value="{{ $PE::num($v('mcq_mark')) }}" data-pe-mark></div>
                                        {!! $msg('mcq_mark') !!}
                                    </div>
                                    <div class="form-group col-6 mb-0">
                                        <label for="pe-mcqn">Each option wrong</label>
                                        <div class="input-group"><div class="input-group-prepend"><span class="input-group-text">−</span></div>
                                            <input id="pe-mcqn" type="number" name="mcq_negative" step="0.01" min="0" max="100" required class="form-control{{ $err('mcq_negative') }}" value="{{ $PE::num($v('mcq_negative')) }}"></div>
                                        {!! $msg('mcq_negative') !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p class="ad-cell-sub mt-3 mb-0">A question or option left blank scores 0. Use 0 for no negative marks.
                            @if($totals) With the questions now: <strong data-pe-total>{{ $PE::num($totals['total']) }}</strong> marks in all ({{ $totals['sba'] }} SBA, {{ $totals['mcq'] }} MCQ with {{ $totals['mcq_options'] }} options).@endif</p>
                    </div>
                </section>
            </div>

            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        <div class="custom-control custom-checkbox mb-2">
                            <input type="checkbox" class="custom-control-input" id="pe-active" name="is_active" value="1" @if($chk('is_active')) checked @endif>
                            <label class="custom-control-label" for="pe-active"><strong>Open for students</strong></label>
                        </div>
                        <div class="custom-control custom-checkbox mb-2">
                            <input type="checkbox" class="custom-control-input" id="pe-shuffle" name="shuffle" value="1" @if($chk('shuffle')) checked @endif>
                            <label class="custom-control-label font-weight-normal" for="pe-shuffle">Shuffle the question order for each attempt</label>
                        </div>
                        <div class="custom-control custom-checkbox mb-3">
                            <input type="checkbox" class="custom-control-input" id="pe-answers" name="show_answers" value="1" @if($chk('show_answers')) checked @endif>
                            <label class="custom-control-label font-weight-normal" for="pe-answers">Show the correct answers and explanations after submitting</label>
                        </div>
                        <div class="form-group">
                            <label for="pe-serial">Order in the list <span class="text-muted">(optional)</span></label>
                            <input id="pe-serial" type="number" name="serial" min="-9999" max="9999" class="form-control{{ $err('serial') }}" value="{{ $v('serial') }}" style="max-width:120px">
                            <small class="form-text text-muted">Lower numbers come first within a chapter.</small>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">{{ $isNew ? 'Save and add questions' : 'Save' }}</button>
                    </div>
                </section>

                <section class="ad-card">
                    <div class="ad-card__head"><h2 class="ad-card__title">Who can take it</h2></div>
                    <div class="ad-card__body">
                        @foreach($PE::ACCESS as $k => $label)
                            <div class="custom-control custom-radio mb-1">
                                <input type="radio" class="custom-control-input" id="pe-access-{{ $k }}" name="access" value="{{ $k }}" @if($access === $k) checked @endif data-pe-access>
                                <label class="custom-control-label font-weight-normal" for="pe-access-{{ $k }}">{{ $label }}</label>
                            </div>
                        @endforeach
                        <div class="mt-2" data-pe-batches @if($access !== 'batches') hidden @endif>
                            <p class="ad-cell-sub mb-1">Students whose enrolment in a ticked batch is approved and running.</p>
                            <input type="search" class="form-control form-control-sm mb-2" placeholder="Find a batch" data-pe-filter aria-label="Find a batch">
                            <div class="pe-batches">
                                @foreach($allBatches as $b)
                                    <label class="pe-batch" data-name="{{ strtolower($b->plan) }}"><input type="checkbox" name="batches[]" value="{{ $b->id }}" @if(in_array((int) $b->id, $picked, true)) checked @endif> {{ $b->plan ?: 'Batch #' . $b->id }}</label>
                                @endforeach
                            </div>
                            {!! $msg('batches') !!}
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </form>

    @if(!$isNew && !$taken)
        <form method="post" action="{{ route('admin.practice-exams.destroy', $exam->id) }}" class="ad-danger-zone" data-confirm="Delete this practice exam and its questions?" data-confirm-label="Delete">
            @csrf<button type="submit" class="btn btn-link text-danger px-0">Delete this practice exam</button>
        </form>
    @endif

    <style>
        .pe-marks { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        @media (max-width: 767.98px) { .pe-marks { grid-template-columns: 1fr; } }
        .pe-marks__h { font-size: 15px; font-weight: 600; margin: 0 0 8px; }
        .pe-batches { max-height: 260px; overflow: auto; border: 1px solid #e3e8ef; border-radius: 8px; padding: 6px 10px; }
        .pe-batch { display: block; font-weight: 400; margin: 3px 0; }
    </style>
@endsection

@section('admin_js')
<script>
(function () {
    var subject = document.querySelector('[data-pe-subject]'), chapter = document.querySelector('[data-pe-chapter]');
    function chapters() {
        var s = subject.value;
        chapter.querySelectorAll('option[data-subject]').forEach(function (o) {
            var show = s === '' || o.getAttribute('data-subject') === s;
            o.hidden = !show; o.disabled = !show;
        });
        if (chapter.selectedOptions[0] && chapter.selectedOptions[0].disabled) chapter.value = '';
    }
    subject.addEventListener('change', chapters); chapters();
    // choosing a chapter first picks its subject
    chapter.addEventListener('change', function () {
        var o = chapter.selectedOptions[0];
        if (o && o.getAttribute('data-subject') && subject.value === '') { subject.value = o.getAttribute('data-subject'); chapters(); }
    });
    var box = document.querySelector('[data-pe-batches]');
    document.querySelectorAll('[data-pe-access]').forEach(function (r) {
        r.addEventListener('change', function () { box.hidden = document.getElementById('pe-access-batches').checked ? false : true; });
    });
    var f = document.querySelector('[data-pe-filter]');
    f.addEventListener('input', function () {
        var q = f.value.trim().toLowerCase();
        box.querySelectorAll('[data-name]').forEach(function (l) { l.hidden = q !== '' && l.getAttribute('data-name').indexOf(q) === -1; });
    });
})();
</script>
@endsection
