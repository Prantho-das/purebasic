@extends('layouts.admin')
{{-- Notices: batch notices go to enrolled students' feeds; the "public" notice shows on the website. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Notices',
        'sub' => number_format($notic->total()) . ' ' . str_plural('notice', $notic->total()) . (($q !== '' || $batch !== '') ? ' (filtered)' : ''),
    ])
        <a href="{{ url('/admin/add/notice') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add notice</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/all/notice') }}">
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Search</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="Title or text">
            </div>
            <div class="ad-filters__field">
                <label for="f-batch">Shown to</label>
                <select id="f-batch" name="batch" class="form-control">
                    <option value="">Everyone</option>
                    @if($hasPublic)<option value="public" @if($batch === 'public') selected @endif>Website (public)</option>@endif
                    @foreach($batches as $b)
                        <option value="{{ $b->id }}" @if($batch === (string) $b->id) selected @endif>{{ $b->plan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if($q !== '' || $batch !== '')<a href="{{ url('/admin/all/notice') }}" class="btn btn-secondary">Clear</a>@endif
            </div>
        </form>

        @if($notic->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-bullhorn', 'title' => 'No notices match'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Notice</th>
                        <th>Shown to</th>
                        <th>Posted</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($notic as $n)
                        <tr>
                            <td style="max-width: 520px">
                                <span class="ad-cell-main">{{ $n->name ?: 'Untitled' }}</span>
                                <div class="ad-cell-sub">{{ \Illuminate\Support\Str::limit(strip_tags($n->notice), 120) }}</div>
                                @if($n->link)<div class="ad-cell-sub"><i class="fas fa-link" aria-hidden="true"></i> {{ \Illuminate\Support\Str::limit($n->link, 60) }}</div>@endif
                            </td>
                            <td>
                                @if($n->batch_id === 'public')
                                    @include('admin.components.chip', ['tone' => 'info', 'label' => 'Website'])
                                @else
                                    {{ $n->plan ?: ($n->batch_name ?: 'Batch #' . $n->batch_id) }}
                                @endif
                                @if($n->sent)<div class="ad-cell-sub tabular">Sent to {{ number_format($n->sent) }}</div>@endif
                            </td>
                            <td class="tabular ad-nowrap">{{ $n->created_at ? \Carbon\Carbon::parse($n->created_at)->format('j M Y') : '—' }}</td>
                            <td class="ad-col-actions">
                                <a href="{{ url('/admin/view/notice/' . $n->id) }}" class="btn btn-secondary btn-sm">View</a>
                                <a href="{{ url('/admin/edit/notice/' . $n->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                <a data-post data-confirm="Delete “{{ \Illuminate\Support\Str::limit($n->name, 60) }}”?{{ $n->sent ? ' It disappears from ' . $n->sent . ' students’ notices.' : '' }} The text is kept in the activity log." data-confirm-label="Delete"
                                   href="{{ url('/admin/delete/notice/' . $n->id) }}" class="btn btn-secondary btn-sm">Delete</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($notic->hasPages())
            <div class="ad-pager">
                <span class="tabular">{{ number_format($notic->firstItem()) }}–{{ number_format($notic->lastItem()) }} of {{ number_format($notic->total()) }}</span>
                {{ $notic->links() }}
            </div>
        @endif
    </div>
@endsection
