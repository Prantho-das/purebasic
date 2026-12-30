@extends('layouts.register')
@section('title', $exam->title . ' - Practice exam')
@section('hide_mobile_nav', '1')
@section('content')
{{--
    Taking a practice exam (PracticeExamController@attempt). The time is kept on the server: this page
    counts down from the seconds left, saves the answers as the student works (and in the browser, in
    case the connection drops), and submits by itself when the time is up.
    SBA: one radio per option. MCQ: each option True or False; a second click clears it.
--}}
<link rel="stylesheet" href="{{ asset('assets/css/question-text.css') }}?v=1">
@php
    $PE = \App\Support\PracticeExams::class;
    $letters = range('A', 'Z');
@endphp

<div class="pt-page">
    <div class="pt-bar">
        <div class="pt-bar__in">
            <div class="pt-bar__title">
                <strong>{{ $exam->title }}</strong>
                <span><span data-pt-done>0</span> of {{ $questions->count() }} answered · {{ $PE::num($totals['total']) }} marks</span>
            </div>
            <div class="pt-timer" data-pt-timer role="timer" aria-live="off" aria-label="Time left">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6"/></svg>
                <span data-pt-clock>--:--</span>
            </div>
            <button type="button" class="pt-submit" data-pt-submit>Submit</button>
        </div>
        <div class="pt-save" data-pt-save aria-live="polite"></div>
    </div>

    <div class="pt-body">
        <form method="post" action="{{ route('practice.submit', $a->id) }}" data-pt-form class="pt-main">
            @csrf
            <input type="hidden" name="answers" value="" data-pt-answers>
            @foreach ($questions as $i => $q)
                @php($ans = $answers[(string) $q->id] ?? null)
                <section class="pt-q" id="pq-{{ $i + 1 }}" data-q="{{ $q->id }}" data-multi="{{ (int) $q->is_multi }}" data-n="{{ $i + 1 }}">
                    <div class="pt-q__head">
                        <span class="pt-q__n">{{ $i + 1 }}</span>
                        <span class="pt-q__type">{{ (int) $q->is_multi === 1 ? 'MCQ · mark each True or False' : 'SBA · choose one' }}</span>
                        <button type="button" class="pt-q__clear" data-pt-clear>Clear</button>
                    </div>
                    <div class="pt-q__text q-rich">{!! \App\Support\RichText::question($q->question) !!}</div>

                    @if ((int) $q->is_multi === 1)
                        <div class="pt-mcq">
                            @foreach ($q->options as $k => $o)
                                @php($v = is_array($ans) && array_key_exists((string) $o->id, $ans) ? (int) $ans[(string) $o->id] : null)
                                <div class="pt-mcq__row" role="group" aria-label="Option {{ $letters[$k] ?? $k + 1 }}">
                                    <span class="pt-letter">{{ $letters[$k] ?? $k + 1 }}</span>
                                    <div class="pt-opt-text">@include('website.practice._option', ['text' => $o->option])</div>
                                    <div class="pt-tf">
                                        <label class="pt-tf__btn pt-tf__btn--t"><input type="radio" name="m{{ $q->id }}_{{ $o->id }}" value="1" data-opt="{{ $o->id }}" @if ($v === 1) checked @endif><span>T</span><span class="sr-only"> True</span></label>
                                        <label class="pt-tf__btn pt-tf__btn--f"><input type="radio" name="m{{ $q->id }}_{{ $o->id }}" value="0" data-opt="{{ $o->id }}" @if ($v === 0) checked @endif><span>F</span><span class="sr-only"> False</span></label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="pt-sba">
                            @foreach ($q->options as $k => $o)
                                <label class="pt-sba__opt">
                                    <input type="radio" name="s{{ $q->id }}" value="{{ $o->id }}" @if ($ans !== null && !is_array($ans) && (int) $ans === (int) $o->id) checked @endif>
                                    <span class="pt-letter">{{ $letters[$k] ?? $k + 1 }}</span>
                                    <span class="pt-opt-text">@include('website.practice._option', ['text' => $o->option])</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endforeach
            <div class="pt-end">
                <button type="button" class="pt-submit pt-submit--big" data-pt-submit>Submit the exam</button>
            </div>
        </form>

        <aside class="pt-side" aria-label="Questions">
            <div class="pt-side__in">
                <h2>Questions</h2>
                <div class="pt-grid" data-pt-grid>
                    @foreach ($questions as $i => $q)
                        <a href="#pq-{{ $i + 1 }}" data-pt-jump="{{ $q->id }}">{{ $i + 1 }}</a>
                    @endforeach
                </div>
                <p class="pt-legend"><span class="pt-dot pt-dot--done"></span> answered <span class="pt-dot pt-dot--part"></span> MCQ part done</p>
            </div>
        </aside>
    </div>
</div>

<div class="pt-modal" data-pt-modal hidden>
    <div class="pt-modal__box" role="dialog" aria-modal="true" aria-labelledby="pt-modal-h">
        <h2 id="pt-modal-h">Submit the exam?</h2>
        <p data-pt-modal-text></p>
        <div class="pt-modal__actions">
            <button type="button" class="pt-btn-ghost" data-pt-cancel>Keep answering</button>
            <button type="button" class="pt-submit" data-pt-confirm>Submit</button>
        </div>
    </div>
</div>

<style>
    .pt-page { background: #f5f8fb; min-height: 100vh; padding-bottom: 60px; }
    .pt-bar { position: sticky; top: 0; z-index: 50; background: #fff; border-bottom: 1px solid #e4e7ec; box-shadow: 0 2px 10px rgba(16,24,40,.05); }
    .pt-bar__in { max-width: 1180px; margin: 0 auto; padding: 10px 16px; display: flex; align-items: center; gap: 14px; }
    .pt-bar__title { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .pt-bar__title strong { font-size: 16px; color: #101828; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .pt-bar__title > span { font-size: 13px; color: #667085; }
    .pt-timer { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 10px; border: 1px solid #d0d5dd; background: #f9fafb; color: #344054; font: 700 18px/1 ui-monospace, Consolas, monospace; }
    .pt-timer.is-warn { background: #fffaeb; border-color: #fec84b; color: #b54708; }
    .pt-timer.is-crit { background: #fef3f2; border-color: #fda29b; color: #b42318; }
    .pt-submit { border: 0; border-radius: 10px; background: #0378a6; color: #fff; font-weight: 600; padding: 9px 18px; cursor: pointer; }
    .pt-submit:hover { background: #035e82; }
    .pt-submit--big { padding: 13px 28px; font-size: 16px; }
    .pt-save { max-width: 1180px; margin: 0 auto; padding: 0 16px 4px; font-size: 12px; color: #667085; min-height: 16px; }
    .pt-save.is-error { color: #b42318; }
    .pt-body { max-width: 1180px; margin: 18px auto 0; padding: 0 16px; display: grid; grid-template-columns: minmax(0, 1fr) 240px; gap: 18px; align-items: start; }
    .pt-q { background: #fff; border: 1px solid #e4e7ec; border-radius: 14px; padding: 18px 20px; margin-bottom: 14px; scroll-margin-top: 90px; }
    .pt-q__head { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
    .pt-q__n { width: 30px; height: 30px; border-radius: 8px; background: #0e2a47; color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 14px; flex: none; }
    .pt-q__type { font-size: 12px; font-weight: 600; color: #0378a6; text-transform: uppercase; letter-spacing: .03em; flex: 1; }
    .pt-q__clear { background: none; border: 0; color: #667085; font-size: 13px; text-decoration: underline; cursor: pointer; visibility: hidden; }
    .pt-q.is-answered .pt-q__clear { visibility: visible; }
    .pt-q__text { font-size: 16px; color: #101828; margin-bottom: 12px; }
    .pt-letter { width: 26px; height: 26px; border-radius: 50%; border: 1px solid #d0d5dd; display: grid; place-items: center; font-size: 13px; font-weight: 600; color: #475467; flex: none; }
    .pt-opt-text { flex: 1; min-width: 0; color: #1d2939; line-height: 1.5; }
    .pt-sba { display: grid; gap: 8px; }
    .pt-sba__opt { display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border: 1px solid #e4e7ec; border-radius: 10px; cursor: pointer; font-weight: 400; margin: 0; }
    .pt-sba__opt input { position: absolute; opacity: 0; pointer-events: none; }
    .pt-sba__opt:hover { border-color: #84caff; }
    .pt-sba__opt.is-on { border-color: #0378a6; background: #eaf8fd; }
    .pt-sba__opt.is-on .pt-letter { background: #0378a6; border-color: #0378a6; color: #fff; }
    .pt-sba__opt.is-focus { outline: 2px solid #0378a6; outline-offset: 2px; }
    .pt-mcq { display: grid; gap: 8px; }
    .pt-mcq__row { display: flex; align-items: center; gap: 10px; padding: 8px 10px 8px 12px; border: 1px solid #e4e7ec; border-radius: 10px; }
    .pt-tf { display: flex; gap: 6px; flex: none; }
    .pt-tf__btn { position: relative; margin: 0; cursor: pointer; }
    .pt-tf__btn input { position: absolute; opacity: 0; pointer-events: none; }
    .pt-tf__btn > span:first-of-type { display: grid; place-items: center; width: 40px; height: 36px; border: 1px solid #d0d5dd; border-radius: 8px; font-weight: 700; color: #475467; background: #fff; }
    .pt-tf__btn--t input:checked + span { background: #067647; border-color: #067647; color: #fff; }
    .pt-tf__btn--f input:checked + span { background: #b42318; border-color: #b42318; color: #fff; }
    .pt-tf__btn input:focus-visible + span { outline: 2px solid #0378a6; outline-offset: 2px; }
    .pt-end { text-align: center; padding: 10px 0 30px; }
    .pt-side { position: sticky; top: 92px; }
    .pt-side__in { background: #fff; border: 1px solid #e4e7ec; border-radius: 14px; padding: 14px; }
    .pt-side h2 { font-size: 14px; font-weight: 700; margin: 0 0 10px; color: #344054; }
    .pt-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px; max-height: 60vh; overflow: auto; }
    .pt-grid a { display: grid; place-items: center; height: 34px; border-radius: 8px; border: 1px solid #d0d5dd; color: #344054; font-size: 13px; font-weight: 600; text-decoration: none; }
    .pt-grid a.is-done { background: #0378a6; border-color: #0378a6; color: #fff; }
    .pt-grid a.is-part { background: #eaf8fd; border-color: #0378a6; color: #035e82; }
    .pt-legend { font-size: 12px; color: #667085; margin: 10px 0 0; display: flex; align-items: center; gap: 4px; flex-wrap: wrap; }
    .pt-dot { width: 10px; height: 10px; border-radius: 3px; display: inline-block; border: 1px solid #0378a6; }
    .pt-dot--done { background: #0378a6; }
    .pt-dot--part { background: #eaf8fd; margin-left: 8px; }
    .pt-modal { position: fixed; inset: 0; z-index: 2000; background: rgba(16,24,40,.55); display: grid; place-items: center; padding: 16px; }
    .pt-modal[hidden] { display: none; }
    .pt-modal__box { background: #fff; border-radius: 16px; padding: 22px 24px; max-width: 420px; width: 100%; }
    .pt-modal__box h2 { font-size: 19px; margin: 0 0 8px; }
    .pt-modal__box p { color: #475467; }
    .pt-modal__actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
    .pt-btn-ghost { background: #fff; border: 1px solid #d0d5dd; border-radius: 10px; padding: 9px 16px; font-weight: 600; color: #344054; cursor: pointer; }
    @media (max-width: 991.98px) {
        .pt-body { grid-template-columns: minmax(0, 1fr); }
        .pt-side { position: static; order: -1; }
        .pt-grid { grid-template-columns: repeat(auto-fill, minmax(38px, 1fr)); max-height: 120px; }
    }
    @media (max-width: 575.98px) {
        .pt-bar__title > span { display: none; }
        .pt-q { padding: 14px; }
        .pt-mcq__row { flex-wrap: wrap; }
        .pt-tf { margin-left: 36px; }
    }
</style>
@endsection

@section('js')
<script>
(function () {
    var ATTEMPT = {{ (int) $a->id }};
    var SAVE_URL = @json(route('practice.save', $a->id));
    var RESULT_URL = @json(route('practice.result', $a->id));
    var endAt = Date.now() + {{ (int) $left }} * 1000;
    var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var form = document.querySelector('[data-pt-form]');
    var KEY = 'pb_practice_' + ATTEMPT;
    var saveBox = document.querySelector('[data-pt-save]');
    var submitting = false, dirty = false, timerSave = null, saving = false;

    // ── answers <-> page
    function collect() {
        var out = {};
        form.querySelectorAll('[data-q]').forEach(function (q) {
            var id = q.getAttribute('data-q');
            if (q.getAttribute('data-multi') === '1') {
                var m = {};
                q.querySelectorAll('input[data-opt]:checked').forEach(function (r) { m[r.getAttribute('data-opt')] = parseInt(r.value, 10); });
                if (Object.keys(m).length) out[id] = m;
            } else {
                var r = q.querySelector('input[type=radio]:checked');
                if (r) out[id] = parseInt(r.value, 10);
            }
        });
        return out;
    }
    function apply(ans) {
        Object.keys(ans || {}).forEach(function (id) {
            var q = form.querySelector('[data-q="' + id + '"]');
            if (!q) return;
            var a = ans[id];
            if (q.getAttribute('data-multi') === '1' && a && typeof a === 'object') {
                Object.keys(a).forEach(function (oid) {
                    var r = q.querySelector('input[data-opt="' + oid + '"][value="' + (a[oid] ? 1 : 0) + '"]');
                    if (r) r.checked = true;
                });
            } else if (typeof a === 'number') {
                var r = q.querySelector('input[type=radio][value="' + a + '"]');
                if (r) r.checked = true;
            }
        });
    }
    function paint() {
        var done = 0;
        form.querySelectorAll('.pt-sba__opt').forEach(function (l) { l.classList.toggle('is-on', l.querySelector('input').checked); });
        form.querySelectorAll('[data-q]').forEach(function (q) {
            var id = q.getAttribute('data-q'), link = document.querySelector('[data-pt-jump="' + id + '"]');
            var any, full;
            if (q.getAttribute('data-multi') === '1') {
                var rows = q.querySelectorAll('.pt-mcq__row').length, marked = q.querySelectorAll('input[data-opt]:checked').length;
                any = marked > 0; full = marked === rows;
            } else {
                any = full = !!q.querySelector('input[type=radio]:checked');
            }
            if (any) done++;
            q.classList.toggle('is-answered', any);
            link.classList.toggle('is-done', full);
            link.classList.toggle('is-part', any && !full);
        });
        document.querySelector('[data-pt-done]').textContent = done;
        return done;
    }

    // what this browser kept is the newest (it is written on every change)
    try { var kept = JSON.parse(localStorage.getItem(KEY) || 'null'); if (kept) { apply(kept); dirty = true; } } catch (e) {}
    paint();

    function changed() {
        try { localStorage.setItem(KEY, JSON.stringify(collect())); } catch (e) {}
        dirty = true;
        paint();
        clearTimeout(timerSave);
        timerSave = setTimeout(save, 1200);
    }
    // MCQ: clicking the chosen True / False again clears it
    form.addEventListener('click', function (e) {
        var label = e.target.closest('.pt-tf__btn');
        if (!label) return;
        var input = label.querySelector('input');
        if (input.checked) { e.preventDefault(); input.checked = false; changed(); }
    });
    form.addEventListener('change', changed);
    form.addEventListener('focusin', function (e) { var l = e.target.closest('.pt-sba__opt'); if (l) l.classList.add('is-focus'); });
    form.addEventListener('focusout', function (e) { var l = e.target.closest('.pt-sba__opt'); if (l) l.classList.remove('is-focus'); });
    form.querySelectorAll('[data-pt-clear]').forEach(function (b) {
        b.addEventListener('click', function () {
            b.closest('[data-q]').querySelectorAll('input[type=radio]').forEach(function (r) { r.checked = false; });
            changed();
        });
    });

    // ── saving
    function status(text, bad) { saveBox.textContent = text; saveBox.classList.toggle('is-error', !!bad); }
    function save() {
        if (!dirty || saving || submitting) return;
        saving = true; dirty = false;
        status('Saving…');
        fetch(SAVE_URL, { method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ answers: collect() }) })
            .then(function (r) {
                if (r.status === 409) { closed(); return null; }
                if (!r.ok) throw new Error(r.status);
                return r.json();
            })
            .then(function (j) {
                saving = false;
                if (!j) return;
                if (typeof j.left === 'number') endAt = Date.now() + j.left * 1000;   // keep in step with the server
                status('Answers saved ' + new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' }));
                if (dirty) save();
            })
            .catch(function () {
                saving = false; dirty = true;
                status('Not saved: check your connection. Your answers are kept in this browser and will be sent again.', true);
                clearTimeout(timerSave); timerSave = setTimeout(save, 5000);
            });
    }
    setInterval(function () { if (dirty) save(); }, 20000);
    if (dirty) save();
    function closed() { submitting = true; try { localStorage.removeItem(KEY); } catch (e) {} location.href = RESULT_URL; }

    // ── timer
    var clock = document.querySelector('[data-pt-clock]'), box = document.querySelector('[data-pt-timer]');
    function two(n) { return (n < 10 ? '0' : '') + n; }
    function tick() {
        var s = Math.max(0, Math.round((endAt - Date.now()) / 1000));
        var h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), x = s % 60;
        clock.textContent = (h ? h + ':' + two(m) : two(m)) + ':' + two(x);
        box.classList.toggle('is-warn', s <= 300 && s > 60);
        box.classList.toggle('is-crit', s <= 60);
        if (s === 0) { submit(true); return; }
        setTimeout(tick, 250);
    }
    tick();

    // ── submit
    var modal = document.querySelector('[data-pt-modal]');
    function submit(auto) {
        if (submitting) return;
        submitting = true;
        document.querySelector('[data-pt-answers]').value = JSON.stringify(collect());
        try { localStorage.removeItem(KEY); } catch (e) {}
        if (auto) status('Time is up: submitting your answers…');
        form.submit();
    }
    document.querySelectorAll('[data-pt-submit]').forEach(function (b) {
        b.addEventListener('click', function () {
            var total = form.querySelectorAll('[data-q]').length, done = paint();
            document.querySelector('[data-pt-modal-text]').textContent = done < total
                ? 'You have answered ' + done + ' of ' + total + ' questions. ' + (total - done) + ' left blank score 0.'
                : 'You have answered all ' + total + ' questions.';
            modal.hidden = false;
            modal.querySelector('[data-pt-confirm]').focus();
        });
    });
    modal.querySelector('[data-pt-cancel]').addEventListener('click', function () { modal.hidden = true; });
    modal.querySelector('[data-pt-confirm]').addEventListener('click', function () { submit(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') modal.hidden = true; });

    window.addEventListener('beforeunload', function (e) {
        if (submitting || !dirty) return;
        // last chance to send what changed
        try { navigator.sendBeacon && navigator.sendBeacon(SAVE_URL, new Blob([JSON.stringify({ answers: collect(), _token: token })], { type: 'application/json' })); } catch (err) {}
    });
})();
</script>
@endsection
