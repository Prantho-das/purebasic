@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
@php $filtering = request('q') || request('status'); @endphp
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Subscribers', 'crumbs' => ['Subscribers' => null],
        'subtitle' => 'People who signed up through the newsletter form on the website.'])
        @slot('actions')
            <a href="{{ route('admin.subscribers.export', request()->only('q', 'status')) }}" class="btn btn-light"><i class="fas fa-file-download"></i> Export CSV{{ $filtering ? ' (filtered)' : '' }}</a>
        @endslot
    @endcomponent

    <div class="cms-stats">
        <div class="cms-stat"><span><i class="cms-dot primary"></i> Total subscribers</span><b>{{ number_format($stats['total']) }}</b></div>
        <div class="cms-stat"><span><i class="cms-dot success"></i> Active</span><b>{{ number_format($stats['active']) }}</b></div>
        <div class="cms-stat"><span><i class="cms-dot"></i> New this month</span><b>{{ number_format($stats['thisMonth']) }}</b></div>
    </div>

    <div class="cms-card flush">
        <form method="GET" class="cms-toolbar" role="search">
            <div class="d-flex flex-wrap align-items-center" style="gap:8px;flex:1">
                <div class="cms-search">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search email or phone" aria-label="Search subscribers">
                </div>
                <select name="status" class="form-control" style="width:auto" aria-label="Status" onchange="this.form.submit()">
                    <option value="">All statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
                <button type="submit" class="btn btn-light">Search</button>
                @if ($filtering)<a href="{{ route('admin.subscribers.index') }}" class="btn btn-link px-2">Clear</a>@endif
            </div>
            <span class="cms-count">{{ number_format($subscribers->total()) }} {{ $filtering ? 'matching' : 'total' }}</span>
        </form>

        @if ($subscribers->isEmpty())
            <div class="cms-empty">
                <div class="icon"><i class="fas fa-envelope-open-text"></i></div>
                @if ($filtering)
                    <h3>No matching subscribers</h3>
                    <p>Try a different search.</p>
                    <a href="{{ route('admin.subscribers.index') }}" class="btn btn-light">Clear search</a>
                @else
                    <h3>No subscribers yet</h3>
                    <p class="mb-0">Sign-ups from the website will appear here.</p>
                @endif
            </div>
        @else
            <div class="cms-table-wrap">
                <table class="cms-table">
                    <thead><tr><th>Email</th><th>Phone</th><th>Status</th><th>Subscribed</th><th class="cms-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($subscribers as $s)
                            <tr>
                                <td class="{{ $s->email ? 'strong' : 'muted' }}">{{ $s->email ?: '—' }}</td>
                                <td class="{{ $s->phone ? '' : 'muted' }}">{{ $s->phone ?: '—' }}</td>
                                <td>
                                    @if ($s->is_active)
                                        <span class="cms-badge cms-badge-live"><i class="fas fa-circle"></i> Active</span>
                                    @else
                                        <span class="cms-badge cms-badge-hidden"><i class="fas fa-circle"></i> Inactive</span>
                                    @endif
                                </td>
                                <td class="muted" style="white-space:nowrap" title="{{ $s->created_at }}">{{ $s->created_at ? $s->created_at->format('d M Y, g:i A') : '—' }}</td>
                                <td class="cms-col-actions">
                                    <form method="POST" action="{{ route('admin.subscribers.destroy', $s->id) }}"
                                        data-confirm-title="Remove subscriber?" data-confirm="{{ $s->email ?: $s->phone }} will be removed from the list." data-confirm-button="Remove">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="cms-icon-btn danger" title="Remove" aria-label="Remove {{ $s->email ?: $s->phone }}"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($subscribers->hasPages())
                <div class="cms-card-foot">
                    <span>Showing {{ $subscribers->firstItem() }}–{{ $subscribers->lastItem() }} of {{ number_format($subscribers->total()) }}</span>
                    {{ $subscribers->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
