@extends('layouts.admin')
{{-- Durations & fees (batch_duration): what a student can buy for each batch. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Durations & fees',
        'sub' => number_format($allBatchDuration->total()) . ' ' . str_plural('option', $allBatchDuration->total()),
    ])
        <a href="{{ route('add.duration') }}{{ request('batch') ? '?batch=' . (int) request('batch') : '' }}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1" aria-hidden="true"></i>New duration</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ route('show.duration') }}">
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-search">Batch name</label>
                <input id="f-search" class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="Part of the name">
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if(request('search') || request('batch'))
                    <a class="btn btn-secondary" href="{{ route('show.duration') }}">Clear</a>
                @endif
            </div>
        </form>

        @if($allBatchDuration->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-clock', 'title' => 'No durations match'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Batch</th>
                        <th class="num">Duration</th>
                        <th class="num">Fee ৳</th>
                        <th>Information</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($allBatchDuration as $data)
                        <tr>
                            <td>
                                <span class="ad-cell-main">{{ $data->plan ?: 'Batch #' . $data->bd_batch_id . ' (missing)' }}</span>
                                <div class="ad-cell-sub">Option #{{ $data->bd_id }}</div>
                            </td>
                            <td class="num">{{ $data->bd_duration }} days</td>
                            <td class="num">{{ number_format((float) $data->bd_fee) }}</td>
                            <td class="ad-cell-sub">{{ \Illuminate\Support\Str::limit(strip_tags($data->information), 80) ?: '—' }}</td>
                            <td class="ad-col-actions">
                                <a href="{{ url('/admin/admission/editbatchduration/' . $data->bd_id) }}" class="btn btn-secondary btn-sm">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($allBatchDuration->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($allBatchDuration->firstItem()) }}–{{ number_format($allBatchDuration->lastItem()) }} of {{ number_format($allBatchDuration->total()) }}</span>
                    {{ $allBatchDuration->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
