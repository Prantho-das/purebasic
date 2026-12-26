@extends('layouts.admin')
{{-- Add / edit an exam question with its options (ModeltestController). Options keep their ids when edited: students' answers point to them. --}}
@php
    $editing = $q->exists;
    // $ctx (question bank) or the exam defaults: back link, form action, whether "Free preview" is shown
    $ctx = $ctx ?? [
        'back' => url('/admin/questions/' . $exam->id),
        'action' => $editing ? url('/admin/edit/questions/' . $q->id) : url('/admin/add/questions/' . $exam->id),
        'free' => false,
    ];
    $isFree = $errors->any() ? (bool) old('is_free') : (bool) $q->is_free;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback d-block">' . e($errors->first($f)) . '</div>' : ''; };
    $multi = $errors->any() ? (bool) old('is_multi') : (bool) $q->is_multi;
    $letters = range('A', 'Z');
    if ($errors->any()) {
        $rows = collect((array) old('option', []))->values()->map(function ($r) {
            $text = array_key_exists('html', $r) ? \App\Support\RichText::cleanOption($r['html']) : ($r['text'] ?? '');
            return ['id' => $r['id'] ?? '', 'text' => $text, 'correct' => !empty($r['correct'])];
        });
    } else {
        $rows = $options->map(function ($o) { return ['id' => $o->id, 'text' => $o->option, 'correct' => (bool) $o->correct_or_not]; })->values();
        while ($rows->count() < 5) { $rows->push(['id' => '', 'text' => '', 'correct' => false]); }
    }
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => ($editing ? 'Edit question ' : 'Add question ') . $number,
        'sub' => str_limit($exam->name, 80),
    ])
        <a href="{{ $ctx['back'] }}" class="btn btn-secondary btn-sm">Back to questions</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($taken)
        <div class="alert alert-warning" role="status">Students have taken this exam: saved options can be reworded but not removed, and changing the correct answer doesn't re-mark past results.</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $ctx['action'] }}" class="ad-form" novalidate>
        @csrf
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-q">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-q">Question</h2></div>
                    <div class="ad-card__body">
                        <div class="form-group">
                            <label for="q-text">Question</label>
                            <textarea id="q-text" name="name" rows="3" required class="form-control{{ $err('name') }}" data-rich-text="120" data-rich-scripts>{{ \App\Support\RichText::questionEditable(old('name', $q->question)) }}</textarea>
                            {!! $msg('name') !!}
                        </div>
                        <fieldset class="form-group mb-0">
                            <legend class="col-form-label pt-0">Type</legend>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="is_multi" id="q-mcq" value="1" @if($multi) checked @endif data-type>
                                <label class="form-check-label" for="q-mcq">MCQ <span class="text-muted">(each option true or false)</span></label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="is_multi" id="q-sba" value="0" @unless($multi) checked @endunless data-type>
                                <label class="form-check-label" for="q-sba">SBA <span class="text-muted">(one best answer)</span></label>
                            </div>
                        </fieldset>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-o">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-o">Options</h2></div>
                    <div class="ad-card__body">
                        @if($errors->has('option'))<div class="alert alert-danger py-2" role="alert">{{ $errors->first('option') }}</div>@endif
                        <div data-options>
                            @foreach($rows as $i => $r)
                                <div class="ad-opt-row" data-option>
                                    <span class="ad-opt-row__letter" data-letter aria-hidden="true">{{ $letters[$i] ?? '' }}</span>
                                    <input type="hidden" name="option[{{ $i }}][id]" value="{{ $r['id'] }}">
                                    <label class="sr-only" for="o-{{ $i }}">Option {{ $letters[$i] ?? $i + 1 }}</label>
                                    <div class="ad-opt-edit{{ $err('option.' . $i . '.text') }}" data-opt-edit>
                                        <div id="o-{{ $i }}" class="ad-opt-edit__box" contenteditable="true" role="textbox" aria-multiline="false" spellcheck="true"
                                             data-opt-box data-placeholder="{{ $i < 2 ? 'Option' : 'Option (optional)' }}">{!! \App\Support\RichText::option($r['text']) !!}</div>
                                        <div class="ad-opt-edit__bar" role="toolbar" aria-label="Format option {{ $letters[$i] ?? $i + 1 }}">
                                            <button type="button" data-fmt="bold" title="Bold (Ctrl+B)" aria-label="Bold"><b>B</b></button>
                                            <button type="button" data-fmt="italic" title="Italic (Ctrl+I)" aria-label="Italic"><i>I</i></button>
                                            <button type="button" data-fmt="underline" title="Underline (Ctrl+U)" aria-label="Underline"><u>U</u></button>
                                        </div>
                                        <input type="hidden" name="option[{{ $i }}][html]" value="" data-opt-html>
                                    </div>
                                    <label class="ad-opt-row__correct"><input type="checkbox" name="option[{{ $i }}][correct]" value="1" @if($r['correct']) checked @endif data-correct> <span data-correct-label>{{ $multi ? 'True' : 'Correct' }}</span></label>
                                </div>
                                @if($errors->has('option.' . $i . '.text'))<div class="invalid-feedback d-block ml-4 mb-1">{{ $errors->first('option.' . $i . '.text') }}</div>@endif
                            @endforeach
                        </div>
                        <button type="button" class="btn btn-link px-0 mt-2" data-add-option><i class="fas fa-plus mr-1" aria-hidden="true"></i>Add option</button>
                        <p class="ad-cell-sub mb-0">Leave an option blank to leave it out. Select words and press <b>B</b> (or Ctrl+B) to make them bold.</p>
                        <style>
                            .ad-opt-edit { flex: 1 1 auto; min-width: 0; display: flex; align-items: stretch; border: 1px solid #ced4da; border-radius: .35rem; background: #fff; transition: border-color .15s, box-shadow .15s; }
                            .ad-opt-edit:focus-within { border-color: #80bdff; box-shadow: 0 0 0 .2rem rgba(0, 123, 255, .15); }
                            .ad-opt-edit.is-invalid { border-color: #dc3545; }
                            .ad-opt-edit__box { flex: 1 1 auto; min-width: 0; min-height: 38px; padding: .45rem .75rem; line-height: 1.45; outline: none; word-break: break-word; }
                            .ad-opt-edit__box:empty::before { content: attr(data-placeholder); color: #9aa5b1; }
                            .ad-opt-edit__bar { display: flex; align-items: center; gap: 2px; padding: 0 4px; border-left: 1px solid #e3e8ee; }
                            .ad-opt-edit__bar button { width: 28px; height: 28px; border: 0; border-radius: 4px; background: transparent; color: #5b6b7b; font-size: 14px; line-height: 1; cursor: pointer; }
                            .ad-opt-edit__bar button:hover, .ad-opt-edit__bar button.is-on { background: #e8f0fe; color: #1a56db; }
                        </style>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-e">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-e">Explanation <span class="text-muted">(optional)</span></h2></div>
                    <div class="ad-card__body">
                        <div class="form-group">
                            <label for="q-details">Explanation</label>
                            <textarea id="q-details" name="detailss" rows="4" class="form-control{{ $err('detailss') }}" data-rich-text="200" data-rich-scripts>{{ \App\Support\RichText::questionEditable(old('detailss', $q->detailss)) }}</textarea>
                            <small class="form-text text-muted">Shown to students on the solve sheet after the exam.</small>
                            {!! $msg('detailss') !!}
                        </div>
                        <div class="form-group mb-0">
                            <label for="q-solve">Solve link</label>
                            <input id="q-solve" name="solve_link" type="text" inputmode="url" maxlength="255" class="form-control{{ $err('solve_link') }}" value="{{ old('solve_link', $q->solve_link) }}" placeholder="https://">
                            {!! $msg('solve_link') !!}
                        </div>
                    </div>
                </section>
            </div>
            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        @if($ctx['free'])
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" name="is_free" value="1" id="q-free" @if($isFree) checked @endif>
                                <label class="form-check-label" for="q-free"><strong>Free preview</strong></label>
                            </div>
                            <p class="ad-cell-sub mb-3">Students without a subscription can see this question.</p>
                        @endif
                        @if($editing)
                            <button type="submit" class="btn btn-primary btn-block">Save</button>
                        @else
                            <button type="submit" name="next" value="another" class="btn btn-primary btn-block">Add and write the next</button>
                            <button type="submit" name="next" value="list" class="btn btn-secondary btn-block">Add and go to the list</button>
                        @endif
                    </div>
                </section>
            </aside>
        </div>
    </form>
@endsection

@section('admin_js')
<script>
(function () {
    var box = document.querySelector('[data-options]');
    var letters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    function isMcq() { return document.getElementById('q-mcq').checked; }
    function relabel() {
        box.querySelectorAll('[data-correct-label]').forEach(function (l) { l.textContent = isMcq() ? 'True' : 'Correct'; });
    }
    document.querySelectorAll('[data-type]').forEach(function (r) { r.addEventListener('change', relabel); });
    // SBA: ticking one correct option unticks the others.
    box.addEventListener('change', function (e) {
        if (!e.target.matches('[data-correct]') || isMcq() || !e.target.checked) { return; }
        box.querySelectorAll('[data-correct]').forEach(function (c) { if (c !== e.target) { c.checked = false; } });
    });
    // ── Option editors: bold / italic / underline, one line, plain-text paste
    function fmtState() {
        box.querySelectorAll('[data-fmt]').forEach(function (b) {
            var inThisRow = b.closest('[data-opt-edit]').contains(document.activeElement);
            b.classList.toggle('is-on', inThisRow && document.queryCommandState(b.getAttribute('data-fmt')));
        });
    }
    box.addEventListener('mousedown', function (e) {
        var b = e.target.closest('[data-fmt]');
        if (!b) { return; }
        e.preventDefault();   // keep the selection in the option
        var ed = b.closest('[data-opt-edit]').querySelector('[data-opt-box]');
        if (document.activeElement !== ed) { ed.focus(); }
        document.execCommand(b.getAttribute('data-fmt'), false, null);
        fmtState();
    });
    box.addEventListener('keydown', function (e) {
        if (!e.target.matches('[data-opt-box]')) { return; }
        if (e.key === 'Enter') { e.preventDefault(); }   // an option is one line
    });
    box.addEventListener('paste', function (e) {
        if (!e.target.closest('[data-opt-box]')) { return; }
        e.preventDefault();
        var t = (e.clipboardData || window.clipboardData).getData('text').replace(/\s+/g, ' ');
        document.execCommand('insertText', false, t);
    });
    document.addEventListener('selectionchange', fmtState);
    box.addEventListener('input', function (e) {
        var ed = e.target.closest('[data-opt-box]');
        if (ed && ed.textContent.trim() === '' && !ed.querySelector('img')) { ed.innerHTML = ''; }   // show the placeholder again
    });
    document.querySelector('[data-opt-box]').closest('form').addEventListener('submit', function () {
        box.querySelectorAll('[data-opt-edit]').forEach(function (w) {
            w.querySelector('[data-opt-html]').value = w.querySelector('[data-opt-box]').innerHTML;
        });
    });

    document.querySelector('[data-add-option]').addEventListener('click', function () {
        var rows = box.querySelectorAll('[data-option]');
        if (rows.length >= 26) { return; }
        var i = rows.length;
        var row = rows[rows.length - 1].cloneNode(true);
        row.querySelector('[data-letter]').textContent = letters[i];
        row.querySelectorAll('input').forEach(function (inp) {
            inp.name = inp.name.replace(/option\[\d+\]/, 'option[' + i + ']');
            if (inp.type === 'checkbox') { inp.checked = false; } else { inp.value = ''; }
        });
        var ed = row.querySelector('[data-opt-box]');
        ed.id = 'o-' + i;
        ed.innerHTML = '';
        ed.setAttribute('data-placeholder', 'Option (optional)');
        row.querySelector('[data-opt-edit]').classList.remove('is-invalid');
        row.querySelector('[role=toolbar]').setAttribute('aria-label', 'Format option ' + letters[i]);
        row.querySelector('label.sr-only').setAttribute('for', 'o-' + i);
        row.querySelector('label.sr-only').textContent = 'Option ' + letters[i];
        box.appendChild(row);
        ed.focus();
    });
})();
</script>
@endsection
