@extends('layouts.admin')
{{-- Add / edit an exam (ModeltestController). Students see an exam through its batches; a lecture shows it as a quiz through the lecture's Quiz field. --}}
@php
    $editing = $exam->exists;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback d-block">' . e($errors->first($f)) . '</div>' : ''; };
    $v = function ($f) use ($exam) { return old($f, $exam->getAttributes()[$f] ?? null); };
    $patterns = \App\Http\Controllers\ModeltestController::PATTERNS;
    $pattern = (string) $v('exam_pattern');
    $type = (string) $v('exam_type');
    $solve = (string) $v('solve_shet');
    $solve = $solve === 'null' ? '' : $solve;
    $picked = array_map('strval', $errors->any() ? (array) old('batch', []) : $linked);
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit exam' : 'Add exam',
        'sub' => $editing ? str_limit($exam->name, 80) . ' · #' . $exam->id : 'Questions are added after the exam is saved',
    ])
        <a href="{{ url('/admin/all/model') }}" class="btn btn-secondary btn-sm">Back to exams</a>
        @if($editing)<a href="{{ url('/admin/questions/' . $exam->id) }}" class="btn btn-primary btn-sm">Questions ({{ number_format($questions) }})</a>@endif
    @endcomponent

    @include('admin.inc.flash')
    @if($editing && (int) $exam->status === 0)
        <div class="alert alert-warning" role="status">This exam is hidden from students. Show it again from the Hidden tab of Exams.</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $editing ? url('/admin/update/modeltest') : url('/admin/upload/model') }}" class="ad-form" novalidate>
        @csrf
        @if($editing)<input type="hidden" name="id" value="{{ $exam->id }}">@endif
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-exam">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-exam">Exam</h2></div>
                    <div class="ad-card__body">
                        <div class="form-group">
                            <label for="e-name">Name</label>
                            <input id="e-name" name="name" type="text" maxlength="255" required class="form-control{{ $err('name') }}" value="{{ $v('name') }}">
                            {!! $msg('name') !!}
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="e-pattern">Kind</label>
                                <select id="e-pattern" name="exam_pattern" class="form-control{{ $err('exam_pattern') }}">
                                    @php($known = false)
                                    @foreach($patterns as $key => $label)
                                        @php($is = strcasecmp($pattern, $key) === 0)
                                        @php($known = $known || $is)
                                        <option value="{{ $is ? $pattern : $key }}" @if($is) selected @endif>{{ $label }}</option>
                                    @endforeach
                                    @if(!$known && $pattern !== '')<option value="{{ $pattern }}" selected>{{ $pattern }}</option>@endif
                                </select>
                                {!! $msg('exam_pattern') !!}
                            </div>
                            <div class="form-group col-md-4">
                                <label for="e-type">Access</label>
                                <select id="e-type" name="exam_type" class="form-control{{ $err('exam_type') }}" aria-describedby="e-type-help">
                                    <option value="Premium" @if($type === 'Premium') selected @endif>Enrolled students</option>
                                    <option value="Free" @if($type === 'Free') selected @endif>Free</option>
                                    @if(!in_array($type, ['Premium', 'Free'], true))<option value="{{ $type }}" selected>Not set (enrolled students)</option>@endif
                                </select>
                                {!! $msg('exam_type') !!}
                            </div>
                            <div class="form-group col-md-4">
                                <label for="e-serial">Order <span class="text-muted">(optional)</span></label>
                                <input id="e-serial" name="serial" type="text" inputmode="numeric" class="form-control{{ $err('serial') }}" value="{{ $v('serial') }}" placeholder="0">
                                {!! $msg('serial') !!}
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4 mb-md-0">
                                <label for="e-marks">Total marks</label>
                                <input id="e-marks" name="exam_in_minutes" type="text" inputmode="numeric" required class="form-control{{ $err('exam_in_minutes') }}" value="{{ $v('exam_in_minutes') }}">
                                {!! $msg('exam_in_minutes') !!}
                            </div>
                            <div class="form-group col-md-4 mb-md-0">
                                <label for="e-time">Time</label>
                                <div class="input-group">
                                    <input id="e-time" name="ex_time" type="text" inputmode="numeric" required class="form-control{{ $err('ex_time') }}" value="{{ $v('ex_time') }}">
                                    <div class="input-group-append"><span class="input-group-text">minutes</span></div>
                                    {!! $msg('ex_time') !!}
                                </div>
                            </div>
                            <div class="form-group col-md-4 mb-0">
                                <label for="e-solve">Solve sheet <span class="text-muted">(optional)</span></label>
                                <input id="e-solve" name="solve_shet" type="text" inputmode="url" maxlength="255" class="form-control{{ $err('solve_shet') }}" value="{{ old('solve_shet', $solve) }}" placeholder="https://">
                                {!! $msg('solve_shet') !!}
                            </div>
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-batches">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-batches">Batches</h2></div>
                    <div class="ad-card__body">
                        <div class="ad-check-list{{ $errors->has('batch') ? ' is-invalid' : '' }}" data-batch-list role="group" aria-label="Batches">
                            <input type="search" class="form-control form-control-sm mb-2" placeholder="Filter batches" aria-label="Filter batches" data-batch-filter>
                            @foreach($batches->sortBy(function ($b) use ($picked) { return (in_array((string) $b->id, $picked, true) ? '0' : '1') . sprintf('%010d', 999999999 - $b->id); }) as $b)
                                <div class="form-check" data-batch-name="{{ strtolower($b->plan) }}">
                                    <input class="form-check-input" type="checkbox" name="batch[]" value="{{ $b->id }}" id="e-b{{ $b->id }}" @if(in_array((string) $b->id, $picked, true)) checked @endif>
                                    <label class="form-check-label" for="e-b{{ $b->id }}">{{ $b->plan }} <span class="text-muted">#{{ $b->id }}{{ $b->status ? '' : ' · archived' }}</span></label>
                                </div>
                            @endforeach
                        </div>
                        {!! $msg('batch') !!}
                        <p class="ad-cell-sub mb-0 mt-2">The exam is listed for students of the ticked batches.</p>
                    </div>
                </section>
            </div>

            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save' : 'Add exam' }}</button>
                    </div>
                </section>
                @if($editing)
                    <section class="ad-card">
                        <div class="ad-card__body">
                            <p class="ad-cell-sub mb-1">Questions</p>
                            <p class="mb-2"><a href="{{ url('/admin/questions/' . $exam->id) }}">{{ number_format($questions) }} {{ str_plural('question', $questions) }}</a></p>
                            <p class="ad-cell-sub mb-1">Taken</p>
                            <p class="mb-2 tabular">{{ number_format($attempts) }} {{ str_plural('time', $attempts) }}</p>
                            <p class="ad-cell-sub mb-1">Quiz of lectures</p>
                            @forelse($lectures as $l)
                                <p class="mb-1"><a href="{{ url('/admin/edit/lecture-sheet/' . $l->id) }}">{{ str_limit($l->title, 40) }}</a></p>
                            @empty
                                <p class="mb-0 ad-cell-sub">None. To use it as a lecture quiz, enter <strong>{{ $exam->id }}</strong> in the lecture's Quiz field.</p>
                            @endforelse
                        </div>
                    </section>
                @endif
            </aside>
        </div>
    </form>

    @if($editing && !$attempts)
        <form method="post" action="{{ url('/admin/delete/modeltest/' . $exam->id) }}" class="ad-danger-zone"
              data-confirm="Delete the exam “{{ str_limit($exam->name, 60) }}”? Nobody has taken it yet." data-confirm-label="Delete">
            @csrf
            <button type="submit" class="btn btn-link text-danger px-0">Delete this exam</button>
        </form>
    @endif
@endsection

@section('admin_js')
<script>
(function () {
    var list = document.querySelector('[data-batch-list]');
    var filter = list.querySelector('[data-batch-filter]');
    filter.addEventListener('input', function () {
        var q = filter.value.trim().toLowerCase();
        list.querySelectorAll('[data-batch-name]').forEach(function (row) { row.hidden = q !== '' && row.getAttribute('data-batch-name').indexOf(q) === -1; });
    });
})();
</script>
@endsection
