@extends('layouts.admin')
{{-- Bulk SMS: choose courses and who, write the message, check, then send (Admin\BulkSmsController). --}}
@php
    $sel = array_map('intval', (array) old('batches', request('batches', [])));
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
@endphp
@section('content')
    @component('admin.components.page-header', ['title' => 'Bulk SMS', 'sub' => 'Send one message to the students of chosen courses. Check who gets it first; nothing is sent until you press Send.'])
        <a href="{{ route('admin.phone_lists') }}" class="btn btn-secondary btn-sm">Phone lists</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">@if($errors->count() === 1){{ $errors->first() }}@else<ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif</div>
    @endif

    <form method="post" action="{{ route('admin.bulk-sms.preview') }}" id="sms-form" class="ad-grid-main" novalidate>
        @csrf
        <div>
            <section class="ad-card">
                <div class="ad-card__head"><h2 class="ad-card__title">1. Courses <span class="ad-tabs__n" data-sms-picked>{{ count($sel) }}</span></h2></div>
                <div class="ad-card__body">
                    <input type="search" class="form-control form-control-sm mb-2" placeholder="Find a course" data-sms-filter style="max-width:320px" aria-label="Find a course">
                    <div class="sms-batches" data-sms-list>
                        @foreach($batches as $b)
                            <label class="sms-batch" data-name="{{ strtolower($b->plan) }}">
                                <input type="checkbox" name="batches[]" value="{{ $b->id }}" @if(in_array((int) $b->id, $sel, true)) checked @endif>
                                <span>{{ $b->plan ?: 'Batch #' . $b->id }}<small>{{ number_format($b->running) }} running @unless((int) $b->status) · hidden @endunless</small></span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </section>
            <section class="ad-card">
                <div class="ad-card__head"><h2 class="ad-card__title">2. Message</h2></div>
                <div class="ad-card__body">
                    <textarea name="message" id="sms-msg" rows="6" maxlength="{{ \App\Http\Controllers\Admin\BulkSmsController::MAX_LENGTH }}" class="form-control{{ $err('message') }}"
                              placeholder="e.g. Dear {name}, tomorrow's live class starts at 9 pm. - PURE BASIC">{{ old('message', request('message')) }}</textarea>
                    <div class="d-flex justify-content-between flex-wrap mt-1" style="gap:8px">
                        <small class="text-muted">{name} becomes the student’s name and {id} their student ID.</small>
                        <small class="text-muted tabular" data-sms-count>0 characters · 0 SMS</small>
                    </div>
                </div>
            </section>
        </div>
        <div>
            <section class="ad-card">
                <div class="ad-card__head"><h2 class="ad-card__title">3. Who</h2></div>
                <div class="ad-card__body">
                    <div class="form-group">
                        <label for="sms-who">Students</label>
                        <select id="sms-who" name="who" class="form-control">
                            @foreach($who as $k => $label)<option value="{{ $k }}" @if(old('who', request('who', 'running')) === $k) selected @endif>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label for="sms-num">Send to</label>
                        <select id="sms-num" name="numbers" class="form-control">
                            @foreach(['mobile' => 'Mobile number', 'whatsapp' => 'WhatsApp number', 'both' => 'Both (if different)'] as $k => $label)
                                <option value="{{ $k }}" @if(old('numbers', request('numbers', 'mobile')) === $k) selected @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            @if($preview)
                <section class="ad-card sms-preview" aria-live="polite">
                    <div class="ad-card__head"><h2 class="ad-card__title">Ready to send</h2></div>
                    <div class="ad-card__body">
                        <p class="mb-1"><strong class="sms-big">{{ number_format($preview['count']) }}</strong> {{ str_plural('number', $preview['count']) }}
                            · {{ $preview['parts'] }} SMS each · about {{ number_format($preview['count'] * $preview['parts']) }} SMS in all</p>
                        @if($preview['skipped'])<p class="ad-cell-sub mb-2">{{ number_format($preview['skipped']) }} {{ str_plural('student', $preview['skipped']) }} left out: no valid Bangladesh mobile number.</p>@endif
                        <p class="ad-cell-sub mb-1">{{ $preview['sampleName'] ? 'How ' . $preview['sampleName'] . ' gets it:' : 'Message:' }}</p>
                        <div class="sms-bubble">{{ $preview['sample'] }}</div>
                        @if($preview['count'])
                            <button type="submit" class="btn btn-primary btn-block mt-3" formaction="{{ route('admin.bulk-sms.store') }}"
                                    data-confirm="Send this SMS to {{ number_format($preview['count']) }} {{ str_plural('number', $preview['count']) }} now? It can’t be taken back." data-confirm-label="Send">
                                <i class="fas fa-paper-plane" aria-hidden="true"></i> Send to {{ number_format($preview['count']) }}</button>
                        @endif
                    </div>
                </section>
            @endif

            <section class="ad-card">
                <div class="ad-card__body">
                    <button type="submit" class="btn {{ $preview ? 'btn-secondary' : 'btn-primary' }} btn-block">{{ $preview ? 'Check again' : 'Check who gets it' }}</button>
                    <details class="mt-3">
                        <summary class="ad-link-summary">Send a test to one number</summary>
                        <div class="input-group input-group-sm mt-2">
                            <input type="tel" name="test_number" class="form-control" placeholder="01712345678" aria-label="Test number" value="{{ old('test_number') }}">
                            <div class="input-group-append"><button type="submit" class="btn btn-secondary" formaction="{{ route('admin.bulk-sms.test') }}">Send test</button></div>
                        </div>
                    </details>
                </div>
            </section>
        </div>
    </form>

    <section class="ad-card">
        <div class="ad-card__head"><h2 class="ad-card__title">Recent sends</h2></div>
        @if($campaigns->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-sms', 'title' => 'Nothing sent yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>Message</th><th>Courses</th><th>Sent</th><th>When</th></tr></thead>
                    <tbody>
                    @foreach($campaigns as $c)
                        @php($a = json_decode((string) $c->audience, true) ?: [])
                        <tr>
                            <td style="max-width:360px"><a class="ad-cell-main" href="{{ route('admin.bulk-sms.show', $c->id) }}">{{ \Illuminate\Support\Str::limit($c->message, 80) }}</a></td>
                            <td class="ad-cell-sub" style="max-width:240px">{{ \Illuminate\Support\Str::limit(implode(', ', $a['courses'] ?? []), 90) }}</td>
                            <td class="tabular ad-nowrap">{{ number_format($c->sent) }} / {{ number_format($c->total) }}
                                @if($c->failed)<div class="text-danger small">{{ number_format($c->failed) }} failed</div>@endif
                                @if($c->status !== 'done')<div class="small text-muted">{{ $c->status === 'stopped' ? 'Stopped' : 'Not finished' }}</div>@endif</td>
                            <td class="ad-nowrap">{{ \Carbon\Carbon::parse($c->created_at)->format('j M Y, g:i A') }}<div class="ad-cell-sub">{{ $c->by_name }}</div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <style>
        .sms-batches { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 6px; max-height: 380px; overflow: auto; padding: 2px; }
        .sms-batch { display: flex; gap: 8px; align-items: flex-start; border: 1px solid #e3e8ef; border-radius: 8px; padding: 8px 10px; margin: 0; cursor: pointer; font-weight: 400; }
        .sms-batch:has(input:checked) { border-color: #0378a6; background: #eaf8fd; }
        .sms-batch input { margin-top: 3px; }
        .sms-batch small { display: block; color: #5b6675; font-size: 12px; }
        .sms-big { font-size: 22px; }
        .sms-bubble { background: #f2f4f7; border-radius: 12px 12px 12px 4px; padding: 10px 12px; white-space: pre-wrap; font-size: 14px; color: #1d2939; }
        .sms-preview { border-color: #0378a6; }
    </style>
    <script>
        (function () {
            var f = document.querySelector('[data-sms-filter]');
            f.addEventListener('input', function () {
                var q = f.value.trim().toLowerCase();
                document.querySelectorAll('[data-sms-list] [data-name]').forEach(function (el) { el.hidden = q !== '' && el.getAttribute('data-name').indexOf(q) === -1; });
            });
            var picked = document.querySelector('[data-sms-picked]');
            document.querySelector('[data-sms-list]').addEventListener('change', function () {
                picked.textContent = document.querySelectorAll('[data-sms-list] input:checked').length;
            });
            var msg = document.getElementById('sms-msg'), out = document.querySelector('[data-sms-count]');
            function count() {
                var t = msg.value, n = Array.from(t).length, uni = /[^\n\r\x20-\x7E]/.test(t);
                var parts = n === 0 ? 0 : (uni ? (n <= 70 ? 1 : Math.ceil(n / 67)) : (n <= 160 ? 1 : Math.ceil(n / 153)));
                out.textContent = n + ' characters · ' + parts + ' SMS' + (uni ? ' (Bangla / Unicode: 70 a part)' : '');
            }
            msg.addEventListener('input', count); count();
        })();
    </script>
@endsection
