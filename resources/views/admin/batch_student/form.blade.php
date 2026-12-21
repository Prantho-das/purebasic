@extends('layouts.admin')
{{-- Enrol a student by hand ($e null) or correct an enrolment's details: dates, balance, transaction ID, status. --}}
@php
    $num = function ($v) { return $v === null ? '' : (string) round((float) $v, 2); };
    $bad = function ($f) use ($errors) { return $errors->has($f) ? 'is-invalid' : ''; };
    $back = $student ? route('admin.student.subscriptions', $student->id) : url('/admin/batch_student');
    $overpaid = $e ? max(0, (float) $e->paid - (float) $e->payable) : 0;
    $status = (string) old('enroll_status', $e ? (int) $e->enroll_status : 1);
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $e ? 'Edit enrolment' : 'Enrol a student',
        'sub' => $student ? ($student->name ?: 'No name') . ' · #' . $student->id . ' · ' . $student->mobile : null,
    ])
        <a href="{{ $back }}" class="btn btn-secondary btn-sm">Back</a>
    @endcomponent

    @include('admin.inc.flash')

    <form method="post" class="ad-form" action="{{ $e ? route('batch_student.update', $e->id) : route('batch_student.store') }}">
        @csrf
        @if($e) @method('PUT') @endif
        <div class="ad-grid-main">
            <div>
                @if(!$e)
                <section class="ad-card" aria-labelledby="sec-who">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-who">{{ $student ? 'Course' : 'Student and course' }}</h2></div>
                    <div class="ad-card__body ad-card__body--fields"><div class="form-row">
                        @if($student)
                            <input type="hidden" name="student" value="{{ $student->id }}">
                        @else
                        <div class="form-group col-12">
                            <label for="student">Student ID or mobile number</label>
                            <input id="student" name="student" type="text" maxlength="20" required placeholder="e.g. 5706 or 01XXXXXXXXX" class="form-control {{ $bad('student') }}" value="{{ old('student') }}">
                            @if($errors->has('student'))<div class="invalid-feedback d-block">{{ $errors->first('student') }}</div>@endif
                        </div>
                        @endif
                        <div class="form-group col-sm-6">
                            <label for="batch_id">Batch</label>
                            <select id="batch_id" name="batch_id" required class="form-control {{ $bad('batch_id') }}">
                                <option value="">Choose a batch</option>
                                @foreach($batches as $b)
                                    <option value="{{ $b->id }}" data-price="{{ (float) $b->ammount }}" @if((string) old('batch_id') === (string) $b->id) selected @endif>{{ $b->plan }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('batch_id'))<div class="invalid-feedback d-block">{{ $errors->first('batch_id') }}</div>@endif
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="bd_id">Course duration</label>
                            <select id="bd_id" name="bd_id" disabled class="form-control {{ $bad('bd_id') }}"><option value="">Choose a batch first</option></select>
                            @if($errors->has('bd_id'))<div class="invalid-feedback d-block">{{ $errors->first('bd_id') }}</div>@endif
                        </div>
                    </div></div>
                </section>
                @endif
                <section class="ad-card" aria-labelledby="sec-sub">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-sub">Subscription</h2></div>
                    <div class="ad-card__body ad-card__body--fields"><div class="form-row">
                        <div class="form-group col-sm-6">
                            <label for="start">Starts</label>
                            <input id="start" name="start" type="date" @if(!$e) required @endif class="form-control {{ $bad('start') }}" value="{{ old('start', $values['start']) }}">
                            @if($errors->has('start'))<div class="invalid-feedback d-block">{{ $errors->first('start') }}</div>@endif
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="end">Ends</label>
                            <input id="end" name="end" type="date" class="form-control {{ $bad('end') }}" value="{{ old('end', $values['end']) }}">
                            <small class="form-text text-muted" id="end-note" aria-live="polite">{{ $e ? 'A new date gives access through the end of that day.' : 'Filled in from the course duration.' }}</small>
                            @if($errors->has('end'))<div class="invalid-feedback d-block">{{ $errors->first('end') }}</div>@endif
                        </div>
                    </div></div>
                </section>
                <section class="ad-card" aria-labelledby="sec-pay">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-pay">Payment</h2></div>
                    <div class="ad-card__body ad-card__body--fields"><div class="form-row">
                        <div class="form-group col-sm-6">
                            <label for="payable">Price (৳)</label>
                            <input id="payable" name="payable" type="number" min="0" step="any" required class="form-control {{ $bad('payable') }}" value="{{ old('payable', $num($values['payable'])) }}">
                            @if($errors->has('payable'))<div class="invalid-feedback d-block">{{ $errors->first('payable') }}</div>@endif
                        </div>
                        <div class="form-group col-sm-6">
                            <label for="due">Outstanding balance (৳)</label>
                            <input id="due" name="due" type="number" min="0" step="any" required class="form-control {{ $bad('due') }}" value="{{ old('due', $num($values['due'])) }}">
                            <small class="form-text text-muted">What the student still owes. 0 if fully paid.</small>
                            @if($errors->has('due'))<div class="invalid-feedback d-block">{{ $errors->first('due') }}</div>@endif
                        </div>
                        @if(!$e)
                        <div class="form-group col-sm-6">
                            <label for="paid_on">Payment received on</label>
                            <input id="paid_on" name="paid_on" type="date" max="{{ date('Y-m-d') }}" class="form-control {{ $bad('paid_on') }}" value="{{ old('paid_on', date('Y-m-d')) }}">
                            <small class="form-text text-muted">Counts as income on this day.</small>
                            @if($errors->has('paid_on'))<div class="invalid-feedback d-block">{{ $errors->first('paid_on') }}</div>@endif
                        </div>
                        @endif
                        <div class="form-group col-sm-6">
                            <label for="reference">Transaction ID <span class="text-muted">(optional)</span></label>
                            <input id="reference" name="reference" type="text" maxlength="255" autocomplete="off" placeholder="TrxID" class="form-control {{ $bad('reference') }}" value="{{ old('reference', $e ? $e->reference : '') }}">
                            <small class="form-text text-muted">One ID per payment. Leave blank for cash.</small>
                            @if($errors->has('reference'))<div class="invalid-feedback d-block">{{ $errors->first('reference') }}</div>@endif
                        </div>
                    </div></div>
                </section>
            </div>

            <aside class="ad-form-actions">
                <section class="ad-card" aria-labelledby="sec-sum">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-sum">Summary</h2></div>
                    <div class="ad-card__body">
                        <dl class="ad-summary tabular">
                            <div class="ad-summary__wide"><dt>Batch</dt><dd id="sum-batch">{{ $e ? (optional($e->course)->plan ?: 'Batch #' . $e->batch_id) : '—' }}</dd></div>
                            <div class="ad-summary__wide"><dt>Access</dt><dd id="sum-period">—</dd></div>
                            <div><dt>Price</dt><dd id="sum-price">—</dd></div>
                            <div><dt>Paid</dt><dd id="sum-paid">—</dd></div>
                            <div class="ad-summary__total"><dt>Outstanding</dt><dd id="sum-due">—</dd></div>
                        </dl>
                        <div class="form-group">
                            <label for="enroll_status">Status</label>
                            <select id="enroll_status" name="enroll_status" class="form-control {{ $bad('enroll_status') }}">
                                @foreach(['1' => 'Approved (has access)', '0' => 'Pending', '2' => 'Rejected / deactivated'] as $k => $label)
                                    <option value="{{ $k }}" @if($status === (string) $k) selected @endif>{{ $label }}</option>
                                @endforeach
                            </select>
                            @if($errors->has('enroll_status'))<div class="invalid-feedback d-block">{{ $errors->first('enroll_status') }}</div>@endif
                        </div>
                        <div class="custom-control custom-checkbox mb-3" id="notify-row">
                            <input type="hidden" name="notify" value="0">
                            <input type="checkbox" class="custom-control-input" id="notify" name="notify" value="1" @if(old('notify', $e ? '0' : '1') === '1') checked @endif>
                            <label class="custom-control-label" for="notify">{{ $e ? 'Send the confirmation message again' : 'Send confirmation message' }}
                                <span class="ad-cell-sub d-block">SMS (e-mail outside Bangladesh) with the days of access and the batch’s WhatsApp group. Only for an approved enrolment.</span></label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">{{ $e ? 'Save details' : 'Enrol student' }}</button>
                        @if($overpaid > 0)
                            <p class="ad-cell-sub mt-3 mb-0">Overpaid by ৳{{ number_format($overpaid) }}. That is kept unless you change the price or balance.</p>
                        @endif
                        @if($e)
                            <p class="ad-cell-sub mt-3 mb-0">This corrects the enrolment only: nothing is added to the payment history or income.
                                For a new payment, use “Record a payment” on the student’s subscriptions page.</p>
                        @endif
                    </div>
                </section>
            </aside>
        </div>
    </form>

    <script>
    (function () {
        var price = document.getElementById('payable'), due = document.getElementById('due'),
            batch = document.getElementById('batch_id'), start = document.getElementById('start'), end = document.getElementById('end');
        // Saved values: while they are unchanged the saved paid amount is kept (it can be more than the price)
        var saved = {!! json_encode($e ? ['payable' => $values['payable'], 'due' => $values['due'], 'paid' => (float) $e->paid] : null) !!};
        function nice(ymd) { return new Date(ymd + 'T00:00:00Z').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' }); }
        function taka(n) { return '৳' + n.toLocaleString('en-US'); }
        function put(id, text) { document.getElementById(id).textContent = text; }
        function show() {
            var known = price.value !== '' && due.value !== '';
            var paid = saved && +price.value === saved.payable && +due.value === saved.due ? saved.paid : price.value - due.value;
            put('sum-price', price.value === '' ? '—' : taka(+price.value));
            put('sum-paid', !known ? '—' : paid < 0 ? 'Balance is more than the price' : taka(paid));
            put('sum-due', known ? taka(+due.value) : '—');
            document.getElementById('sum-due').classList.toggle('ad-warn-text', +due.value > 0);
            put('sum-period', start.value || end.value ? (start.value ? nice(start.value) : '…') + ' – ' + (end.value ? nice(end.value) : '…') : '—');
            if (batch) put('sum-batch', batch.value ? batch.options[batch.selectedIndex].text : '—');
        }
        [price, due, start, end].forEach(function (f) { f.addEventListener('input', show); f.addEventListener('change', show); });
        show();
        // The confirmation message is only for an approved enrolment
        var status = document.getElementById('enroll_status'), notify = document.getElementById('notify');
        function notifyState() { notify.disabled = status.value !== '1'; document.getElementById('notify-row').style.opacity = notify.disabled ? .55 : 1; }
        status.addEventListener('change', notifyState); notifyState();
        if (!batch) return;

        // New enrolment: the end date (and price) follow the batch's course duration, as in the bKash checkout:
        // a fixed end date if the duration has one, else start + days. A date typed by hand is kept until
        // another batch or duration is chosen.
        var all = {!! json_encode((object) ($durations ?? [])) !!}, oldDuration = {!! json_encode((string) old('bd_id')) !!};
        var note = document.getElementById('end-note'), pick = document.getElementById('bd_id'), typed = false;

        function list() { return all[batch.value] || []; }
        function fillDurations() {
            pick.innerHTML = '';
            list().forEach(function (d) {
                var parts = [d.days + (d.days === 1 ? ' day' : ' days')];
                if (d.fee !== null) parts.push('৳' + d.fee.toLocaleString('en-US'));
                if (d.info) parts.push(d.info);
                if (d.end) parts.push('ends ' + nice(d.end));
                pick.add(new Option(parts.join(' · '), d.id === null ? '' : d.id));
            });
            pick.disabled = !list().length;
            if (pick.disabled) pick.add(new Option(batch.value ? 'No duration saved for this batch' : 'Choose a batch first', ''));
        }
        function setEnd() {
            if (typed) return;
            var d = list()[pick.selectedIndex];
            note.textContent = 'Filled in from the course duration.';
            if (!batch.value) { end.value = ''; return; }
            if (!d) {
                end.value = '';
                note.textContent = 'Choose the end date yourself.';
            } else if (d.end) {
                var over = start.value && d.end < start.value;
                end.value = over ? '' : d.end;
                note.textContent = over ? 'This course duration ended on ' + nice(d.end) + '. Choose the end date yourself.' : 'Fixed end date of this course.';
            } else if (start.value) {
                var t = new Date(start.value + 'T00:00:00Z');
                if (isNaN(t)) return;
                t.setUTCDate(t.getUTCDate() + d.days);
                end.value = t.toISOString().slice(0, 10);
                note.textContent = 'Calculated: start date + ' + d.days + (d.days === 1 ? ' day.' : ' days.');
            } else { end.value = ''; }
        }
        function setPrice() {
            var d = list()[pick.selectedIndex];
            if (d && d.fee !== null) { price.value = d.fee; show(); }
        }
        batch.addEventListener('change', function () {
            var p = batch.options[batch.selectedIndex].getAttribute('data-price');
            typed = false;
            fillDurations();
            // several durations: start with the one that costs the batch's own price
            list().some(function (d, i) { if (d.fee === +p) { pick.selectedIndex = i; return true; } });
            if (p !== null) { price.value = p; show(); }
            setPrice(); setEnd(); show();
        });
        pick.addEventListener('change', function () { typed = false; setPrice(); setEnd(); show(); });
        start.addEventListener('change', function () { setEnd(); show(); });
        end.addEventListener('input', function () { typed = end.value !== ''; note.textContent = typed ? 'Set by hand.' : ''; });

        // Back on the form after an error: keep what was entered
        if (batch.value) {
            fillDurations();
            if (oldDuration) pick.value = oldDuration;
            typed = end.value !== '';
            if (typed) note.textContent = '';
            setEnd(); show();
        }
    })();
    </script>
@endsection
