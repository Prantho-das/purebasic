@extends('layouts.admin')
{{-- Outstanding dues on approved enrolments, and the record of manual settlements. --}}
@php
    $base = array_filter(['batch' => $batch, 'q' => $q, 'sub' => $sub]);
    $link = function (array $extra) use ($base) { return url('/admin/dues') . '?' . http_build_query(array_filter($extra + $base)); };
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Outstanding dues',
        'sub' => number_format($summary->n) . ' approved ' . str_plural('enrolment', $summary->n) . ' owe ৳' . number_format((float) $summary->total),
    ])
        @if($isSuperAdmin && $available)
            <a href="{{ route('admin.dues.bulk') }}" class="btn btn-primary btn-sm"><i class="fas fa-layer-group" aria-hidden="true"></i> Bulk settle</a>
        @endif
    @endcomponent

    @include('admin.inc.flash')
    @if(!$available)
        <div class="alert alert-warning">Settling is switched off until the database migration
            <code>2026_12_11_000001_create_enrolment_settlements_table</code> has been run.</div>
    @endif

    <nav class="ad-tabs" aria-label="Dues">
        <a href="{{ $link([]) }}" @if($tab === 'outstanding') aria-current="page" @endif>Outstanding <span class="ad-tabs__n">{{ number_format($summary->n) }}</span></a>
        <a href="{{ $link(['tab' => 'settled']) }}" @if($tab === 'settled') aria-current="page" @endif>Settlements</a>
    </nav>

    @if($bulkId && $tab === 'settled')
        @php($bulkOpen = $items->getCollection()->contains(function ($x) { return !$x->undone_at; }))
        <div class="alert alert-info d-flex flex-wrap align-items-center" style="gap:8px">
            <span>Showing one bulk settlement ({{ number_format($items->total()) }} {{ str_plural('row', $items->total()) }}).</span>
            <a href="{{ url('/admin/dues') . '?tab=settled' }}">Show all settlements</a>
            @if($isSuperAdmin && $bulkOpen)
                <a data-post data-confirm="Undo this whole bulk? Every settlement in it that is not undone yet goes back into its due." data-confirm-label="Undo bulk"
                   href="{{ route('admin.dues.bulk.undo', $bulkId) }}" class="btn btn-secondary btn-sm ml-auto">Undo whole bulk</a>
            @endif
        </div>
    @endif

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/dues') }}">
            @if($tab === 'settled')<input type="hidden" name="tab" value="settled">@endif
            @if($bulkId)<input type="hidden" name="bulk" value="{{ $bulkId }}">@endif
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Student</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="ID, name, e-mail or mobile">
            </div>
            <div class="ad-filters__field">
                <label for="f-batch">Batch</label>
                <select id="f-batch" name="batch" class="form-control">
                    <option value="">All batches</option>
                    @foreach($batchData as $b)
                        <option value="{{ $b->id }}" @if($batch == $b->id) selected @endif>{{ $b->plan }}</option>
                    @endforeach
                </select>
            </div>
            @if($tab === 'outstanding')
                <div class="ad-filters__field">
                    <label for="f-sub">Subscription</label>
                    <select id="f-sub" name="sub" class="form-control">
                        <option value="">Any</option>
                        <option value="over" @if($sub === 'over') selected @endif>Over (old records)</option>
                        <option value="running" @if($sub === 'running') selected @endif>Still running</option>
                    </select>
                </div>
                <div class="ad-filters__field">
                    <label for="f-sort">Order</label>
                    <select id="f-sort" name="sort" class="form-control">
                        <option value="">Newest first</option>
                        <option value="oldest" @if($sort === 'oldest') selected @endif>Oldest first</option>
                        <option value="largest" @if($sort === 'largest') selected @endif>Largest due first</option>
                    </select>
                </div>
            @endif
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </form>

        @if($items->isEmpty())
            @include('admin.components.empty-state', $tab === 'outstanding'
                ? ['icon' => 'fa-check-circle', 'title' => 'Nothing outstanding here']
                : ['icon' => 'fa-history', 'title' => 'No settlements yet'])
        @elseif($tab === 'outstanding')
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Student</th>
                        <th>Batch</th>
                        <th>Enrolled</th>
                        <th>Subscription</th>
                        <th class="num">Payable ৳</th>
                        <th class="num">Paid ৳</th>
                        <th class="num">Due ৳</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($items as $e)
                        @php($end = $e->subscription_end ? \Carbon\Carbon::parse($e->subscription_end) : null)
                        <tr>
                            <td>
                                <a class="ad-cell-main" href="{{ url('/admin/student_info/' . $e->student_id) }}">{{ $e->name ?: 'Student #' . $e->student_id }}</a>
                                <div class="ad-cell-sub tabular">#{{ $e->student_id }} · {{ $e->mobile }}</div>
                            </td>
                            <td>{{ $e->plan ?: '—' }}</td>
                            <td class="tabular ad-nowrap">{{ $e->created_at ? \Carbon\Carbon::parse($e->created_at)->format('j M Y') : '—' }}</td>
                            <td class="tabular ad-nowrap">
                                @if(!$end)<span class="ad-zero">—</span>
                                @elseif($end->isPast())<span class="ad-cell-sub">Over · {{ $end->format('j M Y') }}</span>
                                @else{{ $end->format('j M Y') }}@endif
                            </td>
                            <td class="num">{{ number_format((float) $e->payable) }}</td>
                            <td class="num">{{ number_format((float) $e->paid) }}</td>
                            <td class="num"><span class="ad-warn-text">{{ number_format((float) $e->due) }}</span></td>
                            <td class="ad-col-actions">
                                @if($available)
                                    <a href="{{ route('admin.dues.show', $e->id) }}" class="btn btn-secondary btn-sm">Settle</a>
                                    <a href="{{ route('admin.dues.show', $e->id) }}?kind=discount" class="btn btn-secondary btn-sm">Discount</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Recorded</th>
                        <th>Student</th>
                        <th>Batch</th>
                        <th>Kind</th>
                        <th class="num">Amount ৳</th>
                        <th>Received on · reference</th>
                        <th>Note</th>
                        <th>By</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($items as $s)
                        <tr>
                            <td class="tabular ad-nowrap">{{ \Carbon\Carbon::parse($s->created_at)->format('j M Y') }}</td>
                            <td><a class="ad-cell-main" href="{{ route('admin.dues.show', $s->batch_student_id) }}">{{ $s->name ?: 'Student #' . $s->student_id }}</a></td>
                            <td>{{ $s->plan ?: '—' }}</td>
                            <td>
                                @include('admin.components.chip', \App\Services\Admin\SettlementService::chip($s->kind))
                                @if($s->undone_at)<div>@include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Undone'])</div>@endif
                                @if(!empty($s->bulk_id) && !$bulkId)<div><a class="ad-cell-sub" href="{{ url('/admin/dues') . '?tab=settled&bulk=' . $s->bulk_id }}">Bulk</a></div>@endif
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
        @endif
        @if($items->hasPages())
            <div class="ad-pager">
                <span class="tabular">{{ number_format($items->firstItem()) }}–{{ number_format($items->lastItem()) }} of {{ number_format($items->total()) }}</span>
                {{ $items->links() }}
            </div>
        @endif
    </div>
@endsection
