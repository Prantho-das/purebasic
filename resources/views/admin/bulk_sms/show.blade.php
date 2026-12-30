@extends('layouts.admin')
{{-- One bulk SMS send: progress (this page sends it step by step), then who got it. --}}
@section('content')
    @component('admin.components.page-header', ['title' => 'Bulk SMS', 'sub' => 'Sent ' . \Carbon\Carbon::parse($c->created_at)->format('j M Y, g:i A') . ' to the students of ' . implode(', ', $audience['courses'] ?? []) . '.'])
        <a href="{{ route('admin.bulk-sms') }}" class="btn btn-secondary btn-sm">New message</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-grid-main">
        <section class="ad-card">
            <div class="ad-card__head"><h2 class="ad-card__title">Progress</h2></div>
            <div class="ad-card__body" data-sms-run data-next="{{ route('admin.bulk-sms.next', $c->id) }}" data-status="{{ $c->status }}">
                <div class="sms-bar" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $c->total }}" aria-valuenow="{{ $c->sent + $c->failed }}">
                    <span data-sms-fill style="width:{{ $c->total ? round(($c->sent + $c->failed) * 100 / $c->total) : 0 }}%"></span>
                </div>
                <p class="mt-2 mb-0 tabular" data-sms-text>
                    {{ number_format($c->sent) }} sent · {{ number_format($c->failed) }} failed · {{ number_format($c->total) }} in all
                </p>
                <p class="ad-cell-sub mb-0" data-sms-note>
                    @if($c->status === 'sending') Sending… keep this page open until it says done. @elseif($c->status === 'stopped') Stopped. @else Done. @endif
                </p>
                <div class="d-flex flex-wrap mt-3" style="gap:8px">
                    @if($c->status === 'sending')
                        <form method="post" action="{{ route('admin.bulk-sms.stop', $c->id) }}" data-sms-stop>@csrf<button class="btn btn-secondary btn-sm">Stop</button></form>
                    @else
                        @if($c->sent + $c->failed < $c->total)
                            <form method="post" action="{{ route('admin.bulk-sms.resume', $c->id) }}">@csrf<button class="btn btn-primary btn-sm">Send the rest</button></form>
                        @endif
                        @if($c->failed)
                            <form method="post" action="{{ route('admin.bulk-sms.resume', $c->id) }}" data-confirm="Try the {{ $c->failed }} failed {{ str_plural('number', $c->failed) }} again?" data-confirm-label="Try again">
                                @csrf<input type="hidden" name="failed" value="1"><button class="btn btn-secondary btn-sm">Try failed again</button></form>
                        @endif
                    @endif
                </div>
            </div>
        </section>
        <section class="ad-card">
            <div class="ad-card__head"><h2 class="ad-card__title">Message</h2></div>
            <div class="ad-card__body">
                <div class="sms-bubble">{{ $c->message }}</div>
                <p class="ad-cell-sub mt-2 mb-0">{{ $who[$audience['who'] ?? ''] ?? '' }}{{ !empty($audience['numbers']) && $audience['numbers'] !== 'mobile' ? ' · ' . ($audience['numbers'] === 'both' ? 'mobile and WhatsApp numbers' : 'WhatsApp numbers') : '' }}</p>
            </div>
        </section>
    </div>

    @if($failed->count())
        <section class="ad-card">
            <div class="ad-card__head"><h2 class="ad-card__title">Not sent <span class="ad-tabs__n">{{ $c->failed }}</span></h2></div>
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>Student</th><th>Number</th><th>Why</th></tr></thead>
                    <tbody>
                    @foreach($failed as $f)
                        <tr><td>@if($f->student_id)<a href="{{ route('admin.student', $f->student_id) }}">{{ $f->name ?: 'Student #' . $f->student_id }}</a>@endif</td>
                            <td class="tabular">{{ $f->mobile }}</td><td class="ad-cell-sub">{{ $f->error }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <style>
        .sms-bar { height: 12px; background: #eef2f6; border-radius: 999px; overflow: hidden; }
        .sms-bar span { display: block; height: 100%; background: #0378a6; transition: width .3s; }
        .sms-bubble { background: #f2f4f7; border-radius: 12px 12px 12px 4px; padding: 10px 12px; white-space: pre-wrap; font-size: 14px; color: #1d2939; }
    </style>
    <script>
        (function () {
            var box = document.querySelector('[data-sms-run]');
            if (!box || box.getAttribute('data-status') !== 'sending') return;
            var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            var fill = box.querySelector('[data-sms-fill]'), text = box.querySelector('[data-sms-text]'), note = box.querySelector('[data-sms-note]');
            var tries = 0;
            function step() {
                fetch(box.getAttribute('data-next'), { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                    .then(function (p) {
                        tries = 0;
                        var done = p.sent + p.failed;
                        fill.style.width = (p.total ? Math.round(done * 100 / p.total) : 100) + '%';
                        text.textContent = p.sent.toLocaleString() + ' sent · ' + p.failed.toLocaleString() + ' failed · ' + p.total.toLocaleString() + ' in all';
                        if (p.status === 'sending') { step(); return; }
                        note.textContent = p.status === 'done' ? 'Done.' : 'Stopped.';
                        setTimeout(function () { location.reload(); }, 800);
                    })
                    .catch(function () {
                        if (++tries < 4) { note.textContent = 'Connection problem, trying again…'; setTimeout(step, 3000); return; }
                        note.textContent = 'Paused: the connection dropped. Reload this page to carry on.';
                    });
            }
            step();
        })();
    </script>
@endsection
