@extends('layouts.admin')
{{-- Settle one enrolment's due by hand: paid earlier (outside the system) or waived. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Settle due',
        'sub' => ($e->name ?: 'Student #' . $e->student_id) . ' · ' . ($e->plan ?: 'Batch #' . $e->batch_id),
    ])
        <a href="{{ $back }}" class="btn btn-secondary btn-sm">Back to dues</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-grid-main">
        <section class="ad-card" aria-labelledby="settle-title">
            <div class="ad-card__head"><h2 class="ad-card__title" id="settle-title">Record a settlement</h2></div>
            <div class="ad-card__body">
                @if(!$available)
                    <div class="alert alert-warning mb-0">Settling is switched off until the database migration
                        <code>2026_12_11_000001_create_enrolment_settlements_table</code> has been run.</div>
                @elseif($due <= 0)
                    @include('admin.components.empty-state', ['icon' => 'fa-check-circle', 'title' => 'Nothing is due on this enrolment'])
                @else
                    <form method="post" action="{{ route('admin.dues.store', $e->id) }}" class="ad-form"
                          data-confirm="Save this settlement? It changes the enrolment's due. You can undo it later." data-confirm-label="Save">
                        @csrf
                        <input type="hidden" name="back" value="{{ $back }}">

                        <fieldset class="form-group">
                            <legend class="ad-legend">What happened?</legend>
                            <div class="custom-control custom-radio">
                                <input type="radio" id="kind-paid" name="kind" value="paid" class="custom-control-input" @if(old('kind', 'paid') === 'paid') checked @endif>
                                <label class="custom-control-label" for="kind-paid"><b>Paid earlier</b> — the student paid outside the system. Adds to "paid".</label>
                            </div>
                            <div class="custom-control custom-radio mt-1">
                                <input type="radio" id="kind-waived" name="kind" value="waived" class="custom-control-input" @if(old('kind') === 'waived') checked @endif>
                                <label class="custom-control-label" for="kind-waived"><b>Waived</b> — written off, no money. Lowers "payable".</label>
                            </div>
                            @if($errors->has('kind'))<div class="invalid-feedback d-block">{{ $errors->first('kind') }}</div>@endif
                        </fieldset>

                        <div class="form-row">
                            <div class="form-group col-sm-6">
                                <label for="amount">Amount ৳</label>
                                <input id="amount" name="amount" type="number" min="1" max="{{ $due }}" step="any" required
                                       class="form-control {{ $errors->has('amount') ? 'is-invalid' : '' }}" value="{{ old('amount', $due) }}">
                                <small class="form-text text-muted">Due now: ৳{{ number_format($due) }}</small>
                                @if($errors->has('amount'))<div class="invalid-feedback">{{ $errors->first('amount') }}</div>@endif
                            </div>
                            <div class="form-group col-sm-6" data-kind="paid">
                                <label for="received_on">Received on</label>
                                <input id="received_on" name="received_on" type="date" max="{{ date('Y-m-d') }}"
                                       class="form-control {{ $errors->has('received_on') ? 'is-invalid' : '' }}" value="{{ old('received_on') }}">
                                @if($errors->has('received_on'))<div class="invalid-feedback">{{ $errors->first('received_on') }}</div>@endif
                            </div>
                        </div>
                        <div class="form-group" data-kind="paid">
                            <label for="reference">Reference <span class="text-muted">(optional)</span></label>
                            <input id="reference" name="reference" type="text" maxlength="255" class="form-control"
                                   value="{{ old('reference') }}" placeholder="bKash TrxID, receipt no., bank slip…">
                        </div>
                        <div class="form-group">
                            <label for="note">Note <span class="text-muted" data-kind="paid">(optional)</span><span class="text-muted" data-kind="waived">(required)</span></label>
                            <textarea id="note" name="note" rows="2" maxlength="1000"
                                      class="form-control {{ $errors->has('note') ? 'is-invalid' : '' }}">{{ old('note') }}</textarea>
                            @if($errors->has('note'))<div class="invalid-feedback">{{ $errors->first('note') }}</div>@endif
                        </div>
                        <button type="submit" class="btn btn-primary">Save settlement</button>
                    </form>
                @endif
            </div>
        </section>

        <section class="ad-card" aria-labelledby="enrol-title">
            <div class="ad-card__head"><h2 class="ad-card__title" id="enrol-title">Enrolment</h2></div>
            <dl class="ad-dl">
                <dt>Student</dt><dd><a href="{{ url('/admin/student_info/' . $e->student_id) }}">{{ $e->name ?: '#' . $e->student_id }}</a> <span class="ad-cell-sub">{{ $e->mobile }}</span></dd>
                <dt>Batch</dt><dd>{{ $e->plan ?: '—' }}</dd>
                <dt>Enrolled</dt><dd>{{ $e->created_at ? \Carbon\Carbon::parse($e->created_at)->format('j M Y') : '—' }}</dd>
                <dt>Subscription ends</dt><dd>{{ $e->subscription_end ? \Carbon\Carbon::parse($e->subscription_end)->format('j M Y') : '—' }}</dd>
                <dt>Payable</dt><dd class="tabular">৳{{ number_format((float) $e->payable) }}</dd>
                <dt>Paid</dt><dd class="tabular">৳{{ number_format((float) $e->paid) }}</dd>
                <dt>Due</dt><dd class="tabular"><b class="{{ $due > 0 ? 'ad-warn-text' : '' }}">৳{{ number_format($due) }}</b></dd>
            </dl>
        </section>
    </div>

    @if($settlements->isNotEmpty())
        <section class="ad-card" aria-labelledby="hist-title">
            <div class="ad-card__head"><h2 class="ad-card__title" id="hist-title">Settlements on this enrolment</h2></div>
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>Recorded</th><th>Kind</th><th class="num">Amount ৳</th><th>Received on · reference</th><th>Note</th><th>By</th><th class="ad-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                    @foreach($settlements as $s)
                        <tr>
                            <td class="tabular ad-nowrap">{{ \Carbon\Carbon::parse($s->created_at)->format('j M Y H:i') }}</td>
                            <td>
                                @include('admin.components.chip', $s->kind === 'paid' ? ['tone' => 'success', 'label' => 'Paid earlier'] : ['tone' => 'info', 'label' => 'Waived'])
                                @if($s->undone_at)@include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Undone'])@endif
                            </td>
                            <td class="num">{{ number_format((float) $s->amount) }}</td>
                            <td class="ad-cell-sub tabular">{{ $s->received_on ? \Carbon\Carbon::parse($s->received_on)->format('j M Y') : '—' }}{{ $s->reference ? ' · ' . $s->reference : '' }}</td>
                            <td class="ad-cell-sub">{{ $s->note ?: '—' }}</td>
                            <td class="ad-cell-sub">{{ $s->admin_name ?: '—' }}</td>
                            <td class="ad-col-actions">
                                @if(!$s->undone_at)
                                    <a data-post data-confirm="Undo this settlement? The ৳{{ number_format((float) $s->amount) }} goes back into the due." data-confirm-label="Undo"
                                       href="{{ route('admin.dues.undo', $s->id) }}" class="btn btn-secondary btn-sm">Undo</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection

@section('admin_js')
    <script>
        // Show the fields for the chosen kind (paid: date and reference; waived: note required).
        (function () {
            function sync() {
                var kind = (document.querySelector('input[name=kind]:checked') || {}).value || 'paid';
                document.querySelectorAll('[data-kind]').forEach(function (el) {
                    el.style.display = el.getAttribute('data-kind') === kind ? '' : 'none';
                });
                var date = document.getElementById('received_on'), note = document.getElementById('note');
                if (date) { date.required = kind === 'paid'; }
                if (note) { note.required = kind === 'waived'; }
            }
            document.addEventListener('change', function (e) { if (e.target.name === 'kind') { sync(); } });
            sync();
        })();
    </script>
@endsection
