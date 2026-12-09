@extends('layouts.admin')
{{-- Batches (memberships): durations & fees, website card and active students per batch. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Batches',
        'sub' => number_format($allbatch->total()) . ' ' . ($status === 'archived' ? 'archived' : 'current') . ' ' . str_plural('batch', $allbatch->total()),
    ])
        <a href="{{ url('/admin/addmition/batch/add') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1" aria-hidden="true"></i>New batch</a>
    @endcomponent

    @include('admin.inc.flash')

    <nav class="ad-tabs" aria-label="Batch status">
        @foreach($tabs as $key => $tab)
            <a href="{{ $tab['url'] }}" @if($status === $key) aria-current="page" @endif>
                {{ $tab['label'] }} <span class="ad-tabs__n">{{ number_format($tab['count']) }}</span>
            </a>
        @endforeach
    </nav>

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/addmition/batch') }}">
            @if($status === 'archived')<input type="hidden" name="status" value="archived">@endif
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-search">Batch name</label>
                <input id="f-search" class="form-control" type="search" name="search" value="{{ $search }}" placeholder="Part of the name">
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if($search !== '')
                    <a class="btn btn-secondary" href="{{ url('/admin/addmition/batch') }}{{ $status === 'archived' ? '?status=archived' : '' }}">Clear</a>
                @endif
            </div>
        </form>

        @if($allbatch->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-layer-group', 'title' => $search !== '' ? 'No batches match "' . $search . '"' : 'No batches here'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Batch</th>
                        <th>Durations &amp; fees</th>
                        <th>Website card</th>
                        <th class="num">Active students</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($allbatch as $b)
                        @php($list = $durations[(string) $b->id] ?? collect())
                        @php($card = $cards[$b->id] ?? null)
                        <tr>
                            <td>
                                <span class="ad-cell-main">{{ $b->plan }}</span>
                                <div class="ad-cell-sub">
                                    #{{ $b->id }}{{ $b->type ? ' · ' . $b->type : '' }}{{ $b->graduation ? ' · ' . $b->graduation : '' }}
                                </div>
                            </td>
                            <td>
                                @forelse($list as $d)
                                    <a class="ad-pill" href="{{ url('/admin/admission/editbatchduration/' . $d->bd_id) }}" title="Edit this duration">
                                        {{ $d->bd_duration }} d · ৳{{ number_format((float) $d->bd_fee) }}
                                    </a>
                                @empty
                                    <span title="Students cannot buy this batch until it has a duration and fee">
                                        @include('admin.components.chip', ['tone' => 'warning', 'label' => 'None'])
                                    </span>
                                @endforelse
                            </td>
                            <td>
                                @if($card)
                                    <a href="{{ url('/admin/batchPackage/edit/' . $card->id) }}" class="ad-cell-sub">{{ \Illuminate\Support\Str::limit($card->title, 40) }}</a>
                                    <div>@include('admin.components.chip', $card->showing_status == 1 ? ['tone' => 'success', 'label' => 'Shown'] : ['tone' => 'neutral', 'label' => 'Hidden'])</div>
                                @else
                                    <span class="ad-zero">—</span>
                                @endif
                            </td>
                            <td class="num">
                                @if($b->active_count)
                                    <a href="{{ url('/admin/batch_student') }}?status=active&batch={{ $b->id }}">{{ number_format($b->active_count) }}</a>
                                @else
                                    <span class="ad-zero">0</span>
                                @endif
                            </td>
                            <td class="ad-col-actions">
                                @if($status === 'archived')
                                    <a data-post data-confirm="Restore this batch to the current list?" data-confirm-label="Restore"
                                       href="{{ route('restore.batch', $b->id) }}" class="btn btn-secondary btn-sm">Restore</a>
                                @else
                                    <a href="{{ url('/admin/addmition/batch/edit/' . $b->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                    <a href="{{ route('add.duration') }}?batch={{ $b->id }}" class="btn btn-secondary btn-sm" title="Add a duration and fee">
                                        <i class="fas fa-plus" aria-hidden="true"></i><span class="sr-only">Add duration</span>
                                    </a>
                                    <a data-post data-confirm="Archive this batch? It leaves this list and the batch pickers on lecture, exam and notice forms. Students keep their enrolments, and you can restore it." data-confirm-label="Archive"
                                       href="{{ route('delete.batch', $b->id) }}" class="btn btn-secondary btn-sm" title="Archive">
                                        <i class="fas fa-archive" aria-hidden="true"></i><span class="sr-only">Archive</span>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($allbatch->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($allbatch->firstItem()) }}–{{ number_format($allbatch->lastItem()) }} of {{ number_format($allbatch->total()) }}</span>
                    {{ $allbatch->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
