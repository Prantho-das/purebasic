@extends('layouts.admin')
{{-- Manual payment submissions (paidmembers). Filters live in the URL (PaymentFilters). --}}
@php($status = isset($filters['status']) ? $filters['status'] : '')

@section('content')
    @component('admin.components.page-header', [
        'title' => 'Payments',
        'sub' => number_format($items->total()) . ' manual ' . str_plural('submission', $items->total()) . ' (bKash checkout payments are under Renewal history)',
    ])
        <a href="{{ route('admin.payment_checks') }}" class="btn btn-secondary"><i class="fas fa-search-dollar" aria-hidden="true"></i> Payment checks</a>
    @endcomponent

    @include('admin.inc.flash')

    <nav class="ad-tabs" aria-label="Payment status">
        @foreach($tabs as $key => $tab)
            <a href="{{ $tab['url'] }}" @if($status === $key) aria-current="page" @endif>
                {{ $tab['label'] }} <span class="ad-tabs__n">{{ number_format($tab['count']) }}</span>
            </a>
        @endforeach
    </nav>

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/payment') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Student or transaction</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="ID, name, mobile or transaction ID">
            </div>
            <div class="ad-filters__field">
                <label for="f-batch">Batch</label>
                <select id="f-batch" name="batch" class="form-control">
                    <option value="">All batches</option>
                    @foreach($batchData as $b)
                        <option value="{{ $b->id }}" @if(($filters['batch'] ?? null) == $b->id) selected @endif>{{ $b->plan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if(isset($filters['q']) || isset($filters['batch']))
                    <a class="btn btn-secondary" href="{{ url('/admin/payment') }}?status={{ $status }}">Clear</a>
                @endif
            </div>
        </form>

        @if($items->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-receipt', 'title' => 'No payments match these filters'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Submitted</th>
                        <th>Student</th>
                        <th>Batch</th>
                        <th class="num">Amount ৳</th>
                        <th>Method · transaction</th>
                        <th class="num" title="Payable minus paid on the enrolment this payment would be added to">Enrolment due ৳</th>
                        <th>Status</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($items as $p)
                        <tr>
                            <td class="tabular ad-nowrap" title="{{ $p->created_at }}">{{ $p->created_at ? \Carbon\Carbon::parse($p->created_at)->format('j M Y') : '—' }}</td>
                            <td>
                                @if($p->name !== null)
                                    <a class="ad-cell-main" href="{{ url('/admin/student_info/' . $p->student_id) }}">{{ $p->name ?: 'No name' }}</a>
                                    <div class="ad-cell-sub tabular">#{{ $p->student_id }} · {{ $p->mobile }}</div>
                                @else
                                    <span class="ad-cell-sub">Student #{{ $p->student_id }} not found</span>
                                @endif
                            </td>
                            <td>
                                {{ $p->plan ?: '—' }}
                                @if($p->bd_end)
                                    <div class="ad-cell-sub">Package until {{ \Carbon\Carbon::parse($p->bd_end)->format('j M Y') }}</div>
                                @elseif($p->bd_duration)
                                    <div class="ad-cell-sub">{{ $p->bd_duration }}-day package</div>
                                @endif
                            </td>
                            <td class="num">{{ $p->amount !== null ? number_format((float) $p->amount) : '—' }}</td>
                            <td>
                                <span class="ad-cell-main">{{ $p->mar ?: '—' }}</span>
                                <div class="ad-cell-sub tabular">{{ $p->transaction ?: '—' }}</div>
                            </td>
                            <td class="num">
                                @if($p->enrolment_id === null)
                                    @include('admin.components.chip', ['tone' => 'danger', 'label' => 'No enrolment'])
                                @elseif((float) $p->enrolment_due > 0)
                                    <span class="ad-warn-text">{{ number_format((float) $p->enrolment_due) }}</span>
                                @else
                                    <span class="ad-zero">0</span>
                                @endif
                            </td>
                            <td>
                                @if((int) $p->status === 2)
                                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Removed'])
                                @elseif((int) $p->is_approve === 1)
                                    @include('admin.components.chip', ['tone' => 'success', 'label' => 'Approved'])
                                    @if($p->approved_at)<div class="ad-cell-sub tabular">{{ \Carbon\Carbon::parse($p->approved_at)->format('j M Y') }}</div>@endif
                                    @if($p->overwritten)
                                        <div class="ad-warn-text ad-cell-sub" title="The student sent a new payment for this batch after this one was approved, and the old website form wrote it over this row. This amount and transaction ID were never checked or added to the enrolment.">
                                            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i> Replaced after approval, not checked
                                        </div>
                                    @endif
                                @elseif((int) $p->is_approve === 2)
                                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Rejected'])
                                @else
                                    @include('admin.components.chip', ['tone' => 'warning', 'label' => 'Pending'])
                                @endif
                            </td>
                            <td class="ad-col-actions">
                                @if((int) $p->status !== 2)
                                    @if((int) $p->is_approve === 0)
                                        @if($p->enrolment_id !== null)
                                            <a data-post data-confirm="Approve this payment of ৳{{ number_format((float) $p->amount) }}? It is added to the student's enrolment and the student is notified." data-confirm-label="Approve"
                                               href="{{ route('payment_approval', $p->id) }}" class="btn btn-success btn-sm">Approve</a>
                                        @endif
                                        <a data-post data-confirm="Reject this payment?" data-confirm-label="Reject"
                                           href="{{ route('payment_reject', $p->id) }}" class="btn btn-secondary btn-sm">Reject</a>
                                    @endif
                                    <form method="post" action="{{ route('payment.destroy', $p->id) }}" class="d-inline" data-confirm-label="Remove"
                                          data-confirm="Remove this payment from the list? It is kept under &quot;Removed&quot; and the enrolment is not changed.">
                                        @csrf
                                        @method('delete')
                                        <button type="submit" class="btn btn-secondary btn-sm" title="Remove">
                                            <i class="fas fa-archive" aria-hidden="true"></i><span class="sr-only">Remove</span>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($items->firstItem()) }}–{{ number_format($items->lastItem()) }} of {{ number_format($items->total()) }}</span>
                    {{ $items->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
