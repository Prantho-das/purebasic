@extends('layouts.admin')
{{-- Read-only: what students filled in on the website's admission form, with the payment and enrolment it led to. --}}
@php
    $filtered = $q !== '' || $batch || $pay !== '' || $due !== '';
    $tk = function ($v) { return '৳' . number_format((float) $v); };
    $payTone = ['approved' => 'success', 'pending' => 'warning', 'rejected' => 'neutral', 'removed' => 'neutral', 'none' => 'danger'];
    $payLabel = ['approved' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected', 'removed' => 'Removed', 'none' => 'Not found'];
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Admission forms',
        'sub' => number_format($forms->total()) . ($filtered ? ' of ' . number_format($total) : '') . ' ' . str_plural('form', $forms->total()) . ' sent from the website',
    ])
    @endcomponent

    <div class="af-totals" aria-label="Totals of the forms listed">
        <div class="af-total">
            <span class="af-total__label">Payments approved</span>
            <span class="af-total__value tabular">{{ $tk($totals['approved']) }}</span>
        </div>
        <div class="af-total">
            <span class="af-total__label">Payments pending</span>
            <span class="af-total__value tabular">{{ $tk($totals['pending']) }}</span>
        </div>
        <div class="af-total">
            <span class="af-total__label" title="Price of the enrolments these forms led to">Enrolment price</span>
            <span class="af-total__value tabular">{{ $tk($totals['price']) }}</span>
            <span class="af-total__sub tabular">{{ $tk($totals['paid']) }} paid</span>
        </div>
        <div class="af-total {{ $totals['due'] > 0 ? 'is-warn' : '' }}">
            <span class="af-total__label">Due</span>
            <span class="af-total__value tabular">{{ $tk($totals['due']) }}</span>
            <span class="af-total__sub tabular">{{ number_format($totals['owing']) }} {{ str_plural('student', $totals['owing']) }} owe</span>
        </div>
    </div>

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/admission-forms') }}">
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Search</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="Name, phone, e-mail, BMDC, college, transaction or student ID">
            </div>
            <div class="ad-filters__field" style="min-width:220px">
                <label for="f-batch">Batch</label>
                <select id="f-batch" name="batch" class="form-control">
                    <option value="">All batches</option>
                    @foreach($batches as $b)
                        <option value="{{ $b->id }}" @if($batch === (int) $b->id) selected @endif>{{ $b->plan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-pay">Payment</label>
                <select id="f-pay" name="pay" class="form-control">
                    <option value="">Any</option>
                    @foreach($payStates as $k => $label)<option value="{{ $k }}" @if($pay === $k) selected @endif>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-due">Due</label>
                <select id="f-due" name="due" class="form-control">
                    <option value="">Any</option>
                    @foreach($dueStates as $k => $label)<option value="{{ $k }}" @if($due === $k) selected @endif>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if($filtered)<a href="{{ url('/admin/admission-forms') }}" class="btn btn-secondary">Clear</a>@endif
            </div>
        </form>

        @if($forms->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-file-signature', 'title' => $filtered ? 'Nothing matches' : 'No admission forms yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th class="num">#</th>
                        <th>Student</th>
                        <th>BMDC · session · college</th>
                        <th>Batch</th>
                        <th>Payment</th>
                        <th class="num">Price</th>
                        <th class="num">Paid</th>
                        <th class="num">Due</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($forms as $a)
                        @php
                            $p = $a->payment;
                            $e = $a->enrolment;
                            $owes = $e ? max(0, (float) $e->payable - (float) $e->paid) : 0;
                        @endphp
                        <tr>
                            <td class="num tabular ad-cell-sub">{{ $a->id }}</td>
                            <td>
                                @if($a->student_name !== null)
                                    <a href="{{ route('admin.student', $a->pb_id) }}" class="ad-cell-main">{{ $a->name ?: $a->student_name }}</a>
                                    <div class="ad-cell-sub tabular">{{ $a->student_code }}@if($a->phone_number) · {{ $a->phone_number }}@endif</div>
                                @else
                                    <span class="ad-cell-main">{{ $a->name ?: '—' }}</span>
                                    <div class="ad-cell-sub">Account #{{ $a->pb_id }} no longer exists</div>
                                @endif
                                @if($a->email)<div class="ad-cell-sub">{{ $a->email }}</div>@endif
                            </td>
                            <td style="max-width:240px">
                                <div>{{ $a->bmdc ?: '—' }}@if($a->session) · {{ $a->session }}@endif</div>
                                @if($a->college)<div class="ad-cell-sub">{{ $a->college }}</div>@endif
                                @if($a->address)<div class="ad-cell-sub">{{ $a->address }}</div>@endif
                            </td>
                            <td style="max-width:220px">
                                {{ $a->plan ?: ($a->batch_id ? 'Batch #' . $a->batch_id : '—') }}
                                @if($a->enrol_state)
                                    <div class="mt-1">@include('admin.components.chip', ['tone' => $a->enrol_state[0], 'label' => $a->enrol_state[1]])</div>
                                @else
                                    <div class="ad-cell-sub">No enrolment</div>
                                @endif
                            </td>
                            <td class="ad-nowrap">
                                @if($p)
                                    <span class="ad-cell-main tabular">{{ $tk($p->amount) }}</span>
                                    @include('admin.components.chip', ['tone' => $payTone[$a->pay_state], 'label' => $payLabel[$a->pay_state]])
                                @else
                                    @include('admin.components.chip', ['tone' => 'danger', 'label' => 'No payment found'])
                                @endif
                                <div class="ad-cell-sub">{{ $a->payment_method ?: '—' }}@if($a->transaction_id) ·
                                    @if($p)<a class="tabular" href="{{ url('/admin/payment') . '?' . http_build_query(['status' => '', 'q' => $a->transaction_id]) }}" title="Open this payment">{{ $a->transaction_id }}</a>@else<span class="tabular">{{ $a->transaction_id }}</span>@endif
                                @endif</div>
                            </td>
                            <td class="num tabular">{{ $e ? number_format((float) $e->payable) : '—' }}</td>
                            <td class="num tabular">{{ $e ? number_format((float) $e->paid) : '—' }}</td>
                            <td class="num tabular">
                                @if(!$e)
                                    <span class="text-muted">—</span>
                                @elseif($owes > 0)
                                    @if((int) $e->enroll_status === 1)
                                        <a class="ad-warn-text" href="{{ route('admin.dues.show', $e->id) }}" title="Settle or give a discount">{{ number_format($owes) }}</a>
                                    @else
                                        <span class="ad-warn-text">{{ number_format($owes) }}</span>
                                    @endif
                                @else
                                    <span class="ad-zero">0</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($forms->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($forms->firstItem()) }}–{{ number_format($forms->lastItem()) }} of {{ number_format($forms->total()) }}</span>
                    {{ $forms->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection

@section('admin_js')
<style>
    .af-totals { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    .af-total { background: var(--ad-surface); border: 1px solid var(--ad-border); border-radius: 10px; padding: 14px 16px; display: flex; flex-direction: column; gap: 2px; }
    .af-total__label { font-size: 13px; color: var(--ad-muted); font-weight: 500; }
    .af-total__value { font-size: 22px; font-weight: 600; color: var(--ad-text); line-height: 1.3; }
    .af-total__sub { font-size: 12px; color: var(--ad-muted); }
    .af-total.is-warn .af-total__value { color: #b45309; }
    @media (max-width: 900px) { .af-totals { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
</style>
@endsection
