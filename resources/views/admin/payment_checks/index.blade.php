@extends('layouts.admin')
{{-- Payments that need a human look (PaymentCheckService). Every action can be undone. --}}
@php
    $tk = function ($v) { return '৳' . number_format((float) $v); };
    $url = function ($over) use ($kind, $view) {
        $q = array_merge(['kind' => $kind, 'show' => $view === 'open' ? null : $view], $over);
        return url('/admin/payment-checks') . '?' . http_build_query(array_filter($q));
    };
    $help = [
        'twice'    => 'One transaction ID, approved two or more times for the same student and amount. If it was one real payment, remove the extra copy; tick "lower paid" when the copy was also added to the enrolment (check: "Paid" on the enrolment against the payments).',
        'shared'   => 'One transaction ID on payments of different students. Fine when one person paid for several students and the amounts add up to what was received; otherwise one enrolment is marked paid without money.',
        'other'    => 'One transaction ID used more than once in another way: different amounts, different batches, or one copy still pending or rejected.',
        'unlinked' => 'Approved payments for a student and batch with no enrolment. Usually the student moved to another batch. If the money belongs to another enrolment, record it there with Outstanding dues → Settle → "Paid earlier".',
        'overpaid' => 'Enrolments whose "paid" is more than the price. Often caused by a payment approved twice; otherwise a refund or a credit to another batch.',
    ];
    $payChip = function ($p) {
        if ((int) $p->status === 2) return ['neutral', 'Removed'];
        return [[0 => ['warning', 'Pending'], 1 => ['success', 'Approved'], 2 => ['neutral', 'Rejected']][(int) $p->is_approve] ?? ['warning', 'Pending']][0];
    };
@endphp
@section('content')
    @component('admin.components.page-header', ['title' => 'Payment checks', 'sub' => 'Payments that need a look: duplicates, payments without an enrolment, overpaid enrolments'])
        <a href="{{ url('/admin/payment') }}" class="btn btn-secondary">All payments</a>
    @endcomponent

    @include('admin.inc.flash')

    @if(!$ready)
        <div class="alert alert-warning">The review table is not there yet. You can look through the lists, but “Looks fine” and “Remove copy” need the latest database update (<code>php artisan migrate</code>).</div>
    @endif

    <nav class="ad-tabs" aria-label="Kind of check">
        @foreach($kinds as $k => $label)
            <a href="{{ url('/admin/payment-checks') . '?kind=' . $k }}" @if($kind === $k) aria-current="page" @endif>
                {{ $label }} <span class="ad-tabs__n">{{ number_format($counts[$k]) }}</span>
            </a>
        @endforeach
    </nav>

    <div class="ad-card">
        <div class="pc-head">
            <p class="pc-help">{{ $help[$kind] }}</p>
            <div class="ad-seg pc-seg" role="group" aria-label="Show">
                <a href="{{ $url(['show' => null]) }}" @if($view === 'open') aria-current="page" @endif>To check <span class="tabular">{{ $open->count() }}</span></a>
                <a href="{{ $url(['show' => 'checked']) }}" @if($view === 'checked') aria-current="page" @endif>Checked <span class="tabular">{{ $checked->count() }}</span></a>
                @if($kind === 'twice')
                    <a href="{{ $url(['show' => 'fixed']) }}" @if($view === 'fixed') aria-current="page" @endif>Fixed <span class="tabular">{{ $fixed->count() }}</span></a>
                @endif
            </div>
        </div>

        @if($list->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-check-circle', 'title' => $view === 'open' ? 'Nothing left to check here' : 'Nothing here yet'])
        @endif

        @foreach($list as $g)
            <section class="pc-group" aria-label="{{ $kinds[$g->kind] }} {{ $g->ref }}">
                <header class="pc-group__head">
                    <div>
                        @if($g->kind === 'overpaid')
                            @php $e = $g->enrolment; @endphp
                            <span class="pc-group__title">Enrolment #{{ $e->id }}</span>
                            <span class="ad-cell-sub">
                                @if($e->student_name !== null)<a href="{{ route('admin.student', $e->student_id) }}">{{ $e->student_name }}</a> {{ $e->student_code }}@else Account #{{ $e->student_id }} no longer exists @endif
                                · {{ $e->plan ?: 'Batch #' . $e->batch_id }}
                            </span>
                            <div class="pc-figs tabular">Price {{ $tk($e->payable) }} · Paid {{ $tk($e->paid) }} · <span class="ad-warn-text">{{ $tk($g->extra) }} more than the price</span></div>
                        @elseif($g->kind === 'unlinked')
                            @php $p = $g->payments->first(); @endphp
                            <span class="pc-group__title">Payment #{{ $p->id }} · {{ $tk($p->amount) }}</span>
                            <span class="ad-cell-sub">{{ $p->plan ?: 'Batch #' . $p->batch_id }} · no enrolment in this batch
                                @if($p->other_enrolments) · <strong>the student has {{ $p->other_enrolments }} other {{ str_plural('enrolment', $p->other_enrolments) }}</strong>@endif
                            </span>
                        @else
                            <span class="pc-group__title">Transaction <span class="tabular">{{ $g->transaction }}</span></span>
                            <span class="ad-cell-sub">{{ $g->payments->count() }} payments
                                @if($g->kind === 'twice' && $g->extra > 0) · <span class="ad-warn-text">{{ $tk($g->extra) }} approved more than once</span>@endif
                            </span>
                        @endif
                    </div>
                    <div class="pc-group__actions">
                        @if($g->review)
                            <div class="ad-cell-sub pc-review">
                                @if($g->review->action === 'removed')
                                    Copy #{{ $g->review->payment_id }} removed{{ $g->review->paid_adjust ? ', ' . $tk($g->review->paid_adjust) . ' taken off paid' : '' }}
                                @else
                                    Looks fine
                                @endif
                                · {{ $g->review->by_name ?: 'Admin' }}, {{ \Carbon\Carbon::parse($g->review->created_at)->format('j M Y') }}
                                @if($g->review->note)<div>“{{ $g->review->note }}”</div>@endif
                            </div>
                            <a href="{{ route('admin.payment_checks.undo', $g->review->id) }}" class="btn btn-secondary btn-sm" data-post
                               data-confirm="{{ $g->review->action === 'removed' ? 'Put the payment back and restore the paid amount?' : 'Move this back to the list to check?' }}" data-confirm-label="Undo">Undo</a>
                        @elseif($ready)
                            <form method="POST" action="{{ route('admin.payment_checks.ok') }}" class="pc-ok">
                                @csrf
                                <input type="hidden" name="kind" value="{{ $g->kind }}">
                                <input type="hidden" name="ref" value="{{ $g->ref }}">
                                <input type="text" name="note" maxlength="1000" class="form-control form-control-sm" placeholder="Note (optional)" aria-label="Note">
                                <button type="submit" class="btn btn-secondary btn-sm">Looks fine</button>
                            </form>
                        @endif
                    </div>
                </header>

                <div class="ad-table-wrap">
                    <table class="ad-table pc-table">
                        <thead>
                        <tr>
                            <th>Payment</th>
                            <th>Student</th>
                            <th>Batch</th>
                            <th class="num">Amount</th>
                            <th>Status</th>
                            <th class="num" title="The student's enrolment in this batch">Enrolment: price / paid / due</th>
                            @if($g->kind === 'twice' && $view === 'open' && $ready)<th class="ad-col-actions"><span class="sr-only">Actions</span></th>@endif
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($g->payments as $p)
                            @php
                                $chip = $payChip($p);
                                $en = $p->enrolment;
                                $owes = $en ? (float) $en->payable - (float) $en->paid : 0;
                            @endphp
                            <tr @if((int) $p->status === 2) class="pc-removed" @endif>
                                <td class="ad-nowrap">
                                    <a href="{{ url('/admin/payment') . '?' . http_build_query(['status' => '', 'q' => $p->transaction]) }}" class="ad-cell-main tabular">#{{ $p->id }}</a>
                                    <div class="ad-cell-sub tabular" title="{{ $p->created_at }}">{{ $p->created_at ? \Carbon\Carbon::parse($p->created_at)->format('j M Y, g:i a') : '—' }}</div>
                                </td>
                                <td>
                                    @if($p->student_name !== null)
                                        <a href="{{ route('admin.student', $p->student_id) }}" class="ad-cell-main">{{ $p->student_name ?: 'No name' }}</a>
                                        <div class="ad-cell-sub tabular">{{ $p->student_code }}</div>
                                    @else
                                        <span class="ad-cell-sub">Account #{{ $p->student_id }} no longer exists</span>
                                    @endif
                                </td>
                                <td style="max-width:220px">{{ $p->plan ?: 'Batch #' . $p->batch_id }}</td>
                                <td class="num tabular">{!! $p->amount === null ? '<span class="text-muted" title="No amount was recorded">—</span>' : number_format((float) $p->amount) !!}</td>
                                <td>
                                    @include('admin.components.chip', ['tone' => $chip[0], 'label' => $chip[1]])
                                    @if($p->mar)<div class="ad-cell-sub">{{ $p->mar }}</div>@endif
                                </td>
                                <td class="num tabular ad-nowrap">
                                    @if($en)
                                        {{ number_format((float) $en->payable) }} / {{ number_format((float) $en->paid) }} /
                                        @if($owes > 0)
                                            @if((int) $en->enroll_status === 1)<a class="ad-warn-text" href="{{ route('admin.dues.show', $en->id) }}">{{ number_format($owes) }}</a>@else<span class="ad-warn-text">{{ number_format($owes) }}</span>@endif
                                        @elseif($owes < 0)
                                            <span class="ad-warn-text" title="Paid more than the price">+{{ number_format(-$owes) }}</span>
                                        @else
                                            <span class="ad-zero">0</span>
                                        @endif
                                        <div class="ad-cell-sub">Enrolment #{{ $en->id }}</div>
                                    @else
                                        <span class="text-muted">No enrolment</span>
                                    @endif
                                </td>
                                @if($g->kind === 'twice' && $view === 'open' && $ready)
                                    <td class="ad-col-actions">
                                        @if((int) $p->status === 1 && (int) $p->is_approve === 1)
                                            <details class="pc-remove">
                                                <summary class="btn btn-secondary btn-sm">Remove copy</summary>
                                                <form method="POST" action="{{ route('admin.payment_checks.remove', $p->id) }}"
                                                      data-confirm-title="Remove payment #{{ $p->id }}?" data-confirm="It is kept under “Removed” in Payments and can be put back with Undo.">
                                                    @csrf
                                                    @if($en && (float) $p->amount > 0 && (float) $en->paid > 0)
                                                        <label class="pc-check"><input type="checkbox" name="lower_paid" value="1" @if($owes < 0) checked @endif>
                                                            Also take {{ $tk(min((float) $p->amount, (float) $en->paid)) }} off paid on enrolment #{{ $en->id }} (now {{ $tk($en->paid) }})</label>
                                                    @endif
                                                    <input type="text" name="note" maxlength="1000" class="form-control form-control-sm" placeholder="Note (optional)" aria-label="Note">
                                                    <button type="submit" class="btn btn-danger btn-sm">Remove this copy</button>
                                                </form>
                                            </details>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        @if($g->payments->isEmpty())
                            <tr><td colspan="6" class="ad-cell-sub">No payments recorded for this enrolment.</td></tr>
                        @endif
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
@endsection

@section('admin_js')
<style>
    .pc-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 16px 20px; border-bottom: 1px solid var(--ad-border); flex-wrap: wrap; }
    .pc-help { margin: 0; max-width: 760px; font-size: 13.5px; color: var(--ad-muted); }
    .pc-seg a { display: inline-flex; gap: 6px; align-items: center; padding: 6px 12px; border-radius: 6px; color: var(--ad-text); font-size: 13px; font-weight: 500; text-decoration: none; }
    .pc-seg a[aria-current="page"] { background: var(--ad-surface); box-shadow: 0 1px 2px rgba(16,24,40,.12); color: var(--ad-primary); }
    .pc-group { border-bottom: 1px solid var(--ad-border); }
    .pc-group:last-child { border-bottom: 0; }
    .pc-group__head { display: flex; justify-content: space-between; gap: 16px; padding: 14px 20px 6px; flex-wrap: wrap; }
    .pc-group__title { font-weight: 600; margin-right: 8px; }
    .pc-figs { font-size: 13px; margin-top: 2px; }
    .pc-group__actions { display: flex; align-items: flex-start; gap: 10px; }
    .pc-ok { display: flex; gap: 6px; }
    .pc-ok .form-control { width: 220px; }
    .pc-review { max-width: 320px; text-align: right; }
    .pc-table { margin-bottom: 8px; }
    .pc-removed td { opacity: .55; }
    .pc-remove summary { list-style: none; cursor: pointer; }
    .pc-remove summary::-webkit-details-marker { display: none; }
    .pc-remove[open] form { position: absolute; right: 20px; z-index: 5; width: 300px; display: grid; gap: 8px; padding: 12px; background: var(--ad-surface);
        border: 1px solid var(--ad-border); border-radius: 8px; box-shadow: 0 12px 28px rgba(16,24,40,.16); text-align: left; white-space: normal; }
    .pc-check { display: flex; gap: 6px; font-size: 13px; margin: 0; font-weight: 400; }
</style>
@endsection
