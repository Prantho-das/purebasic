@extends('layouts.admin')
{{-- Enrolment confirmation by hand: pick a batch, tick students (all / not sent yet / some), send in rounds with progress. --}}
@php
    $when = function ($t) { return $t ? \Carbon\Carbon::parse($t)->format('j M Y, g:i A') : null; };
    $notSent = $rows->filter(function ($r) { return $r->channel && !($r->last && $r->last->ok); })->count();
    $reachable = $rows->filter(function ($r) { return $r->channel; })->count();
    // SMS parts: one SMS holds 160 characters, a longer one is split into parts of 153
    $len = $preview ? mb_strlen($preview) : 0;
    $parts = $len <= 160 ? 1 : (int) ceil($len / 153);
@endphp

@section('content')
    @component('admin.components.page-header', [
        'title' => 'Confirmation SMS',
        'sub' => $batch ? $batch->plan : 'Send the enrolment confirmation to a batch, to the students you choose, or to one student.',
    ])
        @if($batch)<a href="{{ route('admin.confirmations') }}" class="btn btn-secondary btn-sm">All batches</a>@endif
        <a href="{{ url('/admin/batch_student') }}" class="btn btn-secondary btn-sm">Enrolments</a>
    @endcomponent

    @include('admin.inc.flash')

    @if(!$batch)
        <div class="ad-card">
            <form class="ad-filters" method="get" action="{{ route('admin.confirmations') }}">
                <div class="ad-filters__field ad-filters__field--grow">
                    <label for="c-batch">Batch</label>
                    <select id="c-batch" name="batch" class="form-control" required>
                        <option value="">Choose a batch</option>
                        @foreach($batches as $b)
                            <option value="{{ $b->id }}">{{ $b->plan }}@if(!empty($counts[$b->id])) ({{ number_format($counts[$b->id]) }} active)@endif</option>
                        @endforeach
                    </select>
                </div>
                <div class="ad-filters__actions"><button type="submit" class="btn btn-primary">Show students</button></div>
            </form>
            @php($withStudents = $batches->filter(function ($b) use ($counts) { return !empty($counts[$b->id]); }))
            @if($withStudents->isEmpty())
                @include('admin.components.empty-state', ['icon' => 'fa-sms', 'title' => 'No batch has active students'])
            @else
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <thead><tr><th>Batch</th><th class="num">Active students</th><th class="ad-col-actions"><span class="sr-only">Open</span></th></tr></thead>
                        <tbody>
                        @foreach($withStudents as $b)
                            <tr>
                                <td><a class="ad-cell-main" href="{{ route('admin.confirmations', ['batch' => $b->id]) }}">{{ $b->plan }}</a></td>
                                <td class="num">{{ number_format($counts[$b->id]) }}</td>
                                <td class="ad-col-actions"><a href="{{ route('admin.confirmations', ['batch' => $b->id]) }}" class="btn btn-secondary btn-sm">Choose students</a></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @else
        <div class="ad-grid-main ad-cf-grid">
            <section class="ad-card" aria-labelledby="c-list">
                <div class="ad-card__head">
                    <h2 class="ad-card__title" id="c-list">Active students <span class="ad-cell-sub">{{ number_format($rows->count()) }}</span></h2>
                </div>
                @if($rows->isEmpty())
                    @include('admin.components.empty-state', ['icon' => 'fa-user-check', 'title' => 'No active students in this batch',
                        'text' => 'Only approved enrolments whose subscription is running get the message.'])
                @else
                    <div class="ad-cf-toolbar">
                        <div class="ad-cf-pick" role="group" aria-label="Select">
                            <span class="ad-cell-sub">Select</span>
                            <button type="button" class="ad-cf-chip" data-pick="all">All <b>{{ number_format($reachable) }}</b></button>
                            <button type="button" class="ad-cf-chip" data-pick="new">Not sent yet <b id="c-new">{{ number_format($notSent) }}</b></button>
                            <button type="button" class="ad-cf-chip" data-pick="none">None</button>
                        </div>
                        <input type="search" class="form-control form-control-sm ad-cf-search" id="c-search" placeholder="Find a student: name, ID or mobile" aria-label="Find a student">
                    </div>
                    <div class="ad-table-wrap">
                        <table class="ad-table ad-cf-table" id="c-table">
                            <thead>
                            <tr>
                                <th class="ad-cf-check"><input type="checkbox" id="c-all" aria-label="Select all shown"></th>
                                <th>Student</th>
                                <th>Access</th>
                                <th>Goes by</th>
                                <th>Last sent</th>
                                <th class="ad-col-actions"><span class="sr-only">Send</span></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($rows as $r)
                                @php($s = $r->student)
                                <tr data-id="{{ $r->enrolment->id }}" data-sent="{{ $r->last && $r->last->ok ? 1 : 0 }}"
                                    data-find="{{ mb_strtolower(($s->name ?? '') . ' #' . $r->enrolment->student_id . ' ' . ($s->mobile ?? '') . ' ' . ($s->email ?? '')) }}">
                                    <td class="ad-cf-check">
                                        <input type="checkbox" class="c-pick" value="{{ $r->enrolment->id }}" aria-label="Select {{ $s->name ?? 'student' }}" @if(!$r->channel || !$canSend) disabled @endif>
                                    </td>
                                    <td>
                                        <a class="ad-cell-main" href="{{ url('/admin/student_info/' . $r->enrolment->student_id) }}">{{ ($s->name ?? '') ?: 'No name' }}</a>
                                        <div class="ad-cell-sub tabular">#{{ $r->enrolment->student_id }}@if($s && $s->mobile) · {{ $s->mobile }}@endif</div>
                                    </td>
                                    <td class="tabular ad-nowrap">
                                        @if($r->enrolment->subscription_end)
                                            {{ \Carbon\Carbon::parse($r->enrolment->subscription_end)->format('j M Y') }}
                                            <div class="ad-cell-sub">{{ $r->days }} d left</div>
                                        @else
                                            <span class="ad-cell-sub">No end date</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($r->channel === 'sms')
                                            @include('admin.components.chip', ['tone' => 'info', 'label' => 'SMS'])
                                        @elseif($r->channel === 'email')
                                            @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'E-mail'])
                                        @else
                                            <span class="ad-cell-sub ad-warn-text">No mobile or e-mail</span>
                                        @endif
                                    </td>
                                    <td class="c-status">
                                        @if(!$r->last)
                                            <span class="ad-cell-sub">Never</span>
                                        @elseif($r->last->ok)
                                            <span class="ad-cf-ok"><i class="fas fa-check" aria-hidden="true"></i> {{ $when($r->last->created_at) }}</span>
                                        @else
                                            <span class="ad-cf-bad" title="{{ $r->last->error }}"><i class="fas fa-times" aria-hidden="true"></i> Failed {{ $when($r->last->created_at) }}</span>
                                            <div class="ad-cell-sub">{{ \Illuminate\Support\Str::limit($r->last->error, 60) }}</div>
                                        @endif
                                    </td>
                                    <td class="ad-col-actions">
                                        @if($canSend && $r->channel)
                                            <a data-post href="{{ route('admin.confirmations.one', $r->enrolment->id) }}" class="btn btn-secondary btn-sm"
                                               data-confirm="Send the confirmation {{ $r->channel === 'sms' ? 'SMS to ' . $s->mobile : 'e-mail to ' . $s->email }}?" data-confirm-label="Send">Send</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <aside class="ad-form-actions">
                <section class="ad-card" aria-labelledby="c-msg">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="c-msg">Message</h2></div>
                    <div class="ad-card__body">
                        @if($preview)
                            <div class="ad-cf-bubble">{!! nl2br(e($preview)) !!}</div>
                            <p class="ad-cell-sub mt-2 mb-0">Example for the first student: the days of access differ per student.
                                {{ $len }} characters · {{ $parts }} SMS {{ $parts === 1 ? 'part' : 'parts' }} each.</p>
                        @else
                            <p class="ad-cell-sub mb-0">No active student to show the message for.</p>
                        @endif
                        @if(!$groupLink)
                            <p class="ad-warn-text mt-3 mb-0" style="font-size:13px">This batch has no WhatsApp group link, so the message has none.
                                @if($cardId)<a href="{{ url('admin/batchPackage/edit/' . $cardId) }}">Add it on the course card</a>.@endif</p>
                        @elseif(stripos($groupLink, 'whatsapp') === false)
                            <p class="ad-warn-text mt-3 mb-0" style="font-size:13px">The group link is not a WhatsApp link: {{ $groupLink }}
                                @if($cardId)<a href="{{ url('admin/batchPackage/edit/' . $cardId) }}">Change it</a>@endif</p>
                        @endif

                        @if($canSend && $rows->isNotEmpty())
                            <hr class="ad-cf-rule">
                            <button type="button" class="btn btn-primary btn-block" id="c-send" disabled>Choose students to send to</button>
                            <div class="ad-cf-progress" id="c-progress" hidden>
                                <div class="ad-cf-bar"><span id="c-bar"></span></div>
                                <p class="ad-cell-sub mb-0" id="c-progress-text" aria-live="polite"></p>
                            </div>
                            <p class="ad-cell-sub mt-3 mb-0">Students outside Bangladesh get an e-mail instead. Every message is logged under “Last sent”.</p>
                        @elseif(!$canSend)
                            <p class="ad-cell-sub mt-3 mb-0">You can see this list, but sending needs permission to manage enrolments.</p>
                        @endif
                    </div>
                </section>
            </aside>
        </div>
    @endif
@endsection

@if($batch && $canSend && $rows->isNotEmpty())
@section('admin_js')
<script>
(function () {
    var table = document.getElementById('c-table'), sendBtn = document.getElementById('c-send'), all = document.getElementById('c-all');
    var round = {{ (int) $round }}, url = {!! json_encode(route('admin.confirmations.send')) !!};
    var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var busy = false;
    function boxes(onlyShown) {
        return [].filter.call(table.querySelectorAll('.c-pick'), function (b) {
            return !b.disabled && (!onlyShown || b.closest('tr').style.display !== 'none');
        });
    }
    function picked() { return boxes().filter(function (b) { return b.checked; }); }
    function refresh() {
        var n = picked().length, shown = boxes(true);
        sendBtn.disabled = busy || !n;
        sendBtn.textContent = busy ? 'Sending…' : n ? 'Send to ' + n + ' ' + (n === 1 ? 'student' : 'students') : 'Choose students to send to';
        all.checked = shown.length > 0 && shown.every(function (b) { return b.checked; });
        all.indeterminate = !all.checked && shown.some(function (b) { return b.checked; });
    }
    document.querySelectorAll('[data-pick]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var how = btn.getAttribute('data-pick');
            boxes().forEach(function (b) { b.checked = how === 'all' || (how === 'new' && b.closest('tr').getAttribute('data-sent') !== '1'); });
            refresh();
        });
    });
    all.addEventListener('change', function () { boxes(true).forEach(function (b) { b.checked = all.checked; }); refresh(); });
    table.addEventListener('change', function (e) { if (e.target.classList.contains('c-pick')) refresh(); });
    document.getElementById('c-search').addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        [].forEach.call(table.tBodies[0].rows, function (tr) { tr.style.display = !q || tr.getAttribute('data-find').indexOf(q) !== -1 ? '' : 'none'; });
        refresh();
    });

    function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
    function mark(r) {
        var tr = table.querySelector('tr[data-id="' + r.id + '"]'), cell = tr && tr.querySelector('.c-status');
        if (!cell) return;
        cell.innerHTML = r.ok
            ? '<span class="ad-cf-ok"><i class="fas fa-check" aria-hidden="true"></i> ' + esc(r.at) + '</span>'
            : '<span class="ad-cf-bad"><i class="fas fa-times" aria-hidden="true"></i> Failed ' + esc(r.at) + '</span><div class="ad-cell-sub">' + esc(r.error || '') + '</div>';
        if (r.ok) { tr.setAttribute('data-sent', '1'); tr.querySelector('.c-pick').checked = false; }
        document.getElementById('c-new').textContent = boxes().filter(function (b) { return b.closest('tr').getAttribute('data-sent') !== '1'; }).length;
    }
    function run(ids) {
        var total = ids.length, done = 0, ok = 0, bad = 0;
        var bar = document.getElementById('c-bar'), text = document.getElementById('c-progress-text');
        busy = true; refresh();
        document.getElementById('c-progress').hidden = false;
        function step() {
            bar.style.width = Math.round(done / total * 100) + '%';
            text.textContent = done < total ? 'Sending ' + (done + 1) + '–' + Math.min(done + round, total) + ' of ' + total + '…' : '';
            if (done >= total) { finish(); return; }
            var chunk = ids.slice(done, done + round);
            fetch(url, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ ids: chunk })
            }).then(function (res) { if (!res.ok) throw new Error('HTTP ' + res.status); return res.json(); })
              .then(function (data) {
                  data.results.forEach(function (r) { mark(r); r.ok ? ok++ : bad++; });
                  done += chunk.length; step();
              })
              .catch(function (err) {
                  text.textContent = 'Stopped after ' + done + ' of ' + total + ': ' + err.message + '. Sent ' + ok + ', failed ' + bad + '. Reload the page to see the latest.';
                  busy = false; refresh();
              });
        }
        function finish() {
            busy = false; refresh();
            text.textContent = 'Done: ' + ok + ' sent' + (bad ? ', ' + bad + ' failed (see “Last sent”)' : '') + '.';
            if (window.adToast) adToast(ok + ' confirmation' + (ok === 1 ? '' : 's') + ' sent' + (bad ? ', ' + bad + ' failed' : '') + '.', bad ? 'error' : 'success');
        }
        step();
    }
    sendBtn.addEventListener('click', function () {
        var ids = picked().map(function (b) { return +b.value; });
        if (!ids.length) return;
        adAsk('Send the confirmation to ' + ids.length + ' ' + (ids.length === 1 ? 'student' : 'students') + '? Each gets the SMS (or e-mail) once now.',
            'Send ' + ids.length, function () { run(ids); });
    });
    window.addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = ''; } });
    refresh();
})();
</script>
@endsection
@endif
