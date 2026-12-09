@extends('layouts.admin')
{{-- Bulk settlement of old dues (super admin): criteria → preview of the exact rows → confirm.
     Unticked rows are sent as skip[] (hidden inputs kept in step by the script below), so a long
     list never runs into PHP's max_input_vars. The fingerprint makes the save refuse if any row
     or due changed after the preview. --}}
@php
    $kinds = \App\Services\Admin\SettlementService::KINDS;
    $hidden = array_filter([
        'kind' => $c['kind'], 'batch' => $c['batch'], 'sub' => $c['sub'], 'before' => $c['before'], 'q' => $c['q'],
        'received_on' => $c['kind'] === 'paid' ? $form['received_on'] : null, 'reference' => $c['kind'] === 'paid' ? $form['reference'] : null,
        'note' => $form['note'],
    ], function ($v) { return $v !== null && $v !== ''; });
    $total = $rows ? $rows->sum(function ($r) { return (float) $r->due; }) : 0;
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Bulk settle old dues',
        'sub' => 'Settle the full due of many enrolments at once. Preview first; the whole bulk can be undone.',
    ])
        <a href="{{ url('/admin/dues') }}" class="btn btn-secondary btn-sm">Back to dues</a>
    @endcomponent

    @include('admin.inc.flash')
    @if(!$available)
        <div class="alert alert-warning">Settling is switched off until the database migration
            <code>2026_12_11_000001_create_enrolment_settlements_table</code> has been run.</div>
    @endif

    <section class="ad-card" aria-labelledby="crit-title">
        <div class="ad-card__head"><h2 class="ad-card__title" id="crit-title">1 · Which enrolments, and what happened</h2></div>
        <div class="ad-card__body">
            <form method="get" action="{{ route('admin.dues.bulk') }}" class="ad-form" id="bulk-criteria">
                <input type="hidden" name="preview" value="1">
                <fieldset class="form-group">
                    <legend class="ad-legend">What happened?</legend>
                    <div class="custom-control custom-radio">
                        <input type="radio" id="kind-paid" name="kind" value="paid" class="custom-control-input" @if($c['kind'] === 'paid') checked @endif>
                        <label class="custom-control-label" for="kind-paid"><b>Paid earlier</b> — paid outside the system. Adds the due to "paid".</label>
                    </div>
                    <div class="custom-control custom-radio mt-1">
                        <input type="radio" id="kind-waived" name="kind" value="waived" class="custom-control-input" @if($c['kind'] === 'waived') checked @endif>
                        <label class="custom-control-label" for="kind-waived"><b>Waived</b> — written off, no money. Lowers "payable" by the due.</label>
                    </div>
                </fieldset>

                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label for="b-batch">Batch</label>
                        <select id="b-batch" name="batch" class="form-control">
                            <option value="">All batches</option>
                            @foreach($batchData as $b)
                                <option value="{{ $b->id }}" @if($c['batch'] == $b->id) selected @endif>{{ $b->plan }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="b-sub">Subscription</label>
                        <select id="b-sub" name="sub" class="form-control">
                            <option value="over" @if($c['sub'] === 'over') selected @endif>Over (old records)</option>
                            <option value="running" @if($c['sub'] === 'running') selected @endif>Still running</option>
                            <option value="any" @if($c['sub'] === 'any') selected @endif>Any</option>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label for="b-before">Enrolled before <span class="text-muted">(optional)</span></label>
                        <input id="b-before" name="before" type="date" class="form-control" value="{{ $c['before'] }}">
                    </div>
                </div>
                <div class="form-group">
                    <label for="b-q">Student <span class="text-muted">(optional)</span></label>
                    <input id="b-q" name="q" type="search" class="form-control" value="{{ $c['q'] }}" placeholder="ID, name, e-mail or mobile">
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4" data-kind="paid">
                        <label for="b-received">Received on</label>
                        <input id="b-received" name="received_on" type="date" max="{{ date('Y-m-d') }}" class="form-control" value="{{ $form['received_on'] }}">
                        <small class="form-text text-muted">Saved on every row. Use the best date you know.</small>
                    </div>
                    <div class="form-group col-md-8" data-kind="paid">
                        <label for="b-ref">Reference <span class="text-muted">(optional)</span></label>
                        <input id="b-ref" name="reference" type="text" maxlength="255" class="form-control" value="{{ $form['reference'] }}" placeholder="Ledger page, register no.…">
                    </div>
                </div>
                <div class="form-group">
                    <label for="b-note">Note <span class="text-muted">(required, saved on every row)</span></label>
                    <textarea id="b-note" name="note" rows="2" maxlength="1000" class="form-control" required
                              placeholder="e.g. Paid in cash before 2024, reconciled from the office register">{{ $form['note'] }}</textarea>
                </div>
                @if($problems)
                    <div class="alert alert-danger" role="alert">
                        @foreach($problems as $p)<div>{{ $p }}</div>@endforeach
                    </div>
                @endif
                <button type="submit" class="btn btn-primary">Preview</button>
                <span class="ad-cell-sub ml-2">Nothing is saved until you confirm the preview.</span>
            </form>
        </div>
    </section>

    @if($rows !== null)
        <section class="ad-card" aria-labelledby="prev-title" id="preview">
            <div class="ad-card__head">
                <h2 class="ad-card__title" id="prev-title">2 · Preview</h2>
            </div>
            @if($rows->isEmpty())
                @include('admin.components.empty-state', ['icon' => 'fa-check-circle', 'title' => 'No enrolment with a due matches'])
            @elseif($tooMany)
                <div class="ad-card__body">
                    <div class="alert alert-warning mb-0">More than {{ number_format(\App\Services\Admin\BulkSettlementService::MAX_ROWS) }} enrolments match.
                        Narrow it down by batch or "enrolled before" and preview again.</div>
                </div>
            @else
                <form method="post" action="{{ route('admin.dues.bulk.run') }}" id="bulk-run"
                      data-confirm="Settle the ticked enrolments as “{{ $kinds[$c['kind']] }}”? Each one’s full due is cleared. You can undo the whole bulk later."
                      data-confirm-label="Settle">
                    @csrf
                    @foreach($hidden as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                    <input type="hidden" name="fingerprint" value="{{ $fingerprint }}">
                    <div id="bulk-skips"></div>

                    <div class="ad-card__body">
                        @if($errors->any())
                            <div class="alert alert-danger" role="alert">@foreach($errors->all() as $m)<div>{{ $m }}</div>@endforeach</div>
                        @endif
                        <div class="ad-kpis">
                            @include('admin.components.kpi', ['label' => 'Enrolments to settle', 'value' => new \Illuminate\Support\HtmlString('<span id="bulk-n">' . number_format(count($rows)) . '</span>'), 'base' => 'of ' . number_format(count($rows)) . ' matching', 'icon' => 'fa-list'])
                            @include('admin.components.kpi', ['label' => $c['kind'] === 'paid' ? 'Recorded as paid' : 'Written off', 'value' => new \Illuminate\Support\HtmlString('৳<span id="bulk-total">' . number_format($total) . '</span>'), 'base' => 'of ৳' . number_format($total), 'icon' => 'fa-hand-holding-usd', 'tone' => 'money'])
                        </div>
                    </div>

                    <div class="ad-table-wrap">
                        <table class="ad-table">
                            <thead>
                            <tr>
                                <th style="width:1%"><input type="checkbox" id="bulk-all" checked aria-label="Include all"></th>
                                <th>Student</th>
                                <th>Batch</th>
                                <th>Enrolled</th>
                                <th>Subscription</th>
                                <th class="num">Payable ৳</th>
                                <th class="num">Paid ৳</th>
                                <th class="num">Due ৳</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($rows as $r)
                                @php($end = $r->subscription_end ? \Carbon\Carbon::parse($r->subscription_end) : null)
                                <tr>
                                    <td><input type="checkbox" class="bulk-row" value="{{ $r->id }}" data-due="{{ (float) $r->due }}" checked
                                               aria-label="Include {{ $r->name ?: 'student #' . $r->student_id }}"></td>
                                    <td>
                                        <a class="ad-cell-main" href="{{ route('admin.dues.show', $r->id) }}">{{ $r->name ?: 'Student #' . $r->student_id }}</a>
                                        <div class="ad-cell-sub tabular">#{{ $r->student_id }} · {{ $r->mobile }}</div>
                                    </td>
                                    <td>{{ $r->plan ?: '—' }}</td>
                                    <td class="tabular ad-nowrap">{{ $r->created_at ? \Carbon\Carbon::parse($r->created_at)->format('j M Y') : '—' }}</td>
                                    <td class="tabular ad-nowrap">
                                        @if(!$end)<span class="ad-zero">—</span>
                                        @elseif($end->isPast())<span class="ad-cell-sub">Over · {{ $end->format('j M Y') }}</span>
                                        @else{{ $end->format('j M Y') }}@endif
                                    </td>
                                    <td class="num">{{ number_format((float) $r->payable) }}</td>
                                    <td class="num">{{ number_format((float) $r->paid) }}</td>
                                    <td class="num"><span class="ad-warn-text">{{ number_format((float) $r->due) }}</span></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="ad-card__body">
                        <div class="custom-control custom-checkbox mb-3">
                            <input type="checkbox" class="custom-control-input" id="bulk-checked" name="checked" value="1" required>
                            <label class="custom-control-label" for="bulk-checked">I checked this list. Settle every ticked enrolment for its full due as
                                <b>{{ $kinds[$c['kind']] }}</b>@if($c['kind'] === 'paid'), received on {{ \Carbon\Carbon::parse($form['received_on'])->format('j M Y') }}@endif.</label>
                        </div>
                        <button type="submit" class="btn btn-primary" @if(!$available) disabled @endif>Settle ticked enrolments</button>
                    </div>
                </form>
            @endif
        </section>
    @endif
@endsection

@section('admin_js')
    <script>
        (function () {
            // Criteria form: date and reference only for "paid".
            function syncKind() {
                var kind = (document.querySelector('#bulk-criteria input[name=kind]:checked') || {}).value || 'paid';
                document.querySelectorAll('#bulk-criteria [data-kind]').forEach(function (el) {
                    el.style.display = el.getAttribute('data-kind') === kind ? '' : 'none';
                });
            }
            document.addEventListener('change', function (e) { if (e.target.name === 'kind') { syncKind(); } });
            syncKind();

            // Preview: keep skip[] inputs and the live count / total in step with the ticks.
            var run = document.getElementById('bulk-run');
            if (!run) { return; }
            var boxes = Array.prototype.slice.call(run.querySelectorAll('.bulk-row'));
            var skips = document.getElementById('bulk-skips');
            var all = document.getElementById('bulk-all');
            var fmt = new Intl.NumberFormat('en-US', {maximumFractionDigits: 0});
            function sync() {
                var n = 0, total = 0, html = '';
                boxes.forEach(function (b) {
                    if (b.checked) { n++; total += parseFloat(b.getAttribute('data-due')) || 0; }
                    else { html += '<input type="hidden" name="skip[]" value="' + parseInt(b.value, 10) + '">'; }
                });
                skips.innerHTML = html;
                document.getElementById('bulk-n').textContent = fmt.format(n);
                document.getElementById('bulk-total').textContent = fmt.format(total);
                all.checked = n === boxes.length;
                all.indeterminate = n > 0 && n < boxes.length;
                run.querySelector('button[type=submit]').disabled = n === 0;
            }
            run.addEventListener('change', function (e) {
                if (e.target === all) { boxes.forEach(function (b) { b.checked = all.checked; }); }
                sync();
            });
            sync();
        })();
    </script>
@endsection
