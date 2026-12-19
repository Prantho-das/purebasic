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

    <section class="ad-card">
        <div class="ad-card__body">
            <form method="post" class="ad-form" action="{{ $e ? route('batch_student.update', $e->id) : route('batch_student.store') }}">
                @csrf
                @if($e)
                    @method('PUT')
                    <p><b>{{ optional($e->course)->plan ?: 'Batch #' . $e->batch_id }}</b></p>
                @else
                    <div class="form-row">
                        @if($student)
                            <input type="hidden" name="student" value="{{ $student->id }}">
                        @else
                            <div class="form-group col-sm-6">
                                <label for="student">Student ID or mobile number</label>
                                <input id="student" name="student" type="text" maxlength="20" required class="form-control {{ $bad('student') }}" value="{{ old('student') }}">
                                @if($errors->has('student'))<div class="invalid-feedback">{{ $errors->first('student') }}</div>@endif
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
                            @if($errors->has('batch_id'))<div class="invalid-feedback">{{ $errors->first('batch_id') }}</div>@endif
                        </div>
                    </div>
                @endif

                <div class="form-row">
                    <div class="form-group col-sm-6 col-lg-4">
                        <label for="start">Subscription starts</label>
                        <input id="start" name="start" type="date" @if(!$e) required @endif class="form-control {{ $bad('start') }}" value="{{ old('start', $values['start']) }}">
                        @if($errors->has('start'))<div class="invalid-feedback">{{ $errors->first('start') }}</div>@endif
                    </div>
                    <div class="form-group col-sm-6 col-lg-4">
                        <label for="end">Subscription ends</label>
                        <input id="end" name="end" type="date" class="form-control {{ $bad('end') }}" value="{{ old('end', $values['end']) }}">
                        <small class="form-text text-muted">A new date gives access through the end of that day.</small>
                        @if($errors->has('end'))<div class="invalid-feedback">{{ $errors->first('end') }}</div>@endif
                    </div>
                    <div class="form-group col-sm-6 col-lg-4">
                        <label for="enroll_status">Status</label>
                        <select id="enroll_status" name="enroll_status" class="form-control {{ $bad('enroll_status') }}">
                            @foreach(['1' => 'Approved (has access)', '0' => 'Pending', '2' => 'Rejected / deactivated'] as $k => $label)
                                <option value="{{ $k }}" @if($status === (string) $k) selected @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                        @if($errors->has('enroll_status'))<div class="invalid-feedback">{{ $errors->first('enroll_status') }}</div>@endif
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group col-sm-6 col-lg-4">
                        <label for="payable">Price ৳</label>
                        <input id="payable" name="payable" type="number" min="0" step="any" required class="form-control {{ $bad('payable') }}" value="{{ old('payable', $num($values['payable'])) }}">
                        @if($errors->has('payable'))<div class="invalid-feedback">{{ $errors->first('payable') }}</div>@endif
                    </div>
                    <div class="form-group col-sm-6 col-lg-4">
                        <label for="due">Outstanding balance ৳</label>
                        <input id="due" name="due" type="number" min="0" step="any" required class="form-control {{ $bad('due') }}" value="{{ old('due', $num($values['due'])) }}">
                        <small class="form-text tabular" id="paid-preview" aria-live="polite">Paid = price − outstanding balance</small>
                        @if($errors->has('due'))<div class="invalid-feedback">{{ $errors->first('due') }}</div>@endif
                    </div>
                    @if(!$e)
                        <div class="form-group col-sm-6 col-lg-4">
                            <label for="paid_on">Payment received on</label>
                            <input id="paid_on" name="paid_on" type="date" max="{{ date('Y-m-d') }}" class="form-control {{ $bad('paid_on') }}" value="{{ old('paid_on', date('Y-m-d')) }}">
                            <small class="form-text text-muted">The paid amount counts as income on this day.</small>
                            @if($errors->has('paid_on'))<div class="invalid-feedback">{{ $errors->first('paid_on') }}</div>@endif
                        </div>
                    @endif
                </div>

                <div class="form-row">
                    <div class="form-group col-sm-6 col-lg-4">
                        <label for="reference">Transaction ID (TrxID) <span class="text-muted">(optional)</span></label>
                        <input id="reference" name="reference" type="text" maxlength="255" autocomplete="off" class="form-control {{ $bad('reference') }}" value="{{ old('reference', $e ? $e->reference : '') }}">
                        <small class="form-text text-muted">Each ID can be used for one payment only. Leave blank for cash.</small>
                        @if($errors->has('reference'))<div class="invalid-feedback">{{ $errors->first('reference') }}</div>@endif
                    </div>
                </div>

                @if($overpaid > 0)
                    <p class="form-text text-muted">This enrolment is overpaid by ৳{{ number_format($overpaid) }}. That is kept unless you change the price or balance.</p>
                @endif
                @if($e)
                    <p class="form-text text-muted">This corrects the enrolment only: it adds nothing to the payment history or to income.
                        To record a new payment, use “Record a payment” on the student’s subscriptions page.</p>
                @endif
                <button type="submit" class="btn btn-primary">{{ $e ? 'Save details' : 'Enrol student' }}</button>
            </form>
        </div>
    </section>

    <script>
    (function () {
        var price = document.getElementById('payable'), due = document.getElementById('due'),
            out = document.getElementById('paid-preview'), batch = document.getElementById('batch_id');
        // Saved values: while they are unchanged the saved paid amount is kept (it can be more than the price)
        var saved = {!! json_encode($e ? ['payable' => $values['payable'], 'due' => $values['due'], 'paid' => (float) $e->paid] : null) !!};
        function show() {
            if (price.value === '' || due.value === '') { out.textContent = 'Paid = price − outstanding balance'; return; }
            var paid = saved && +price.value === saved.payable && +due.value === saved.due ? saved.paid : price.value - due.value;
            out.textContent = paid < 0 ? 'The balance is more than the price' : 'Paid: ৳' + paid.toLocaleString('en-US');
        }
        price.addEventListener('input', show);
        due.addEventListener('input', show);
        if (batch) batch.addEventListener('change', function () {
            var p = batch.options[batch.selectedIndex].getAttribute('data-price');
            if (p !== null) { price.value = p; show(); }
        });
        show();
    })();
    </script>
@endsection
