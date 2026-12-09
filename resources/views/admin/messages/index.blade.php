@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
@php $filtering = request('q') || request('status'); @endphp
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Messages', 'crumbs' => ['Messages' => null],
        'subtitle' => 'Messages sent with the form on the Contact page. Opening a message marks it as read.'])
        @slot('actions')
            <a href="{{ route('admin.pages.edit', 'contact') }}" class="btn btn-light"><i class="fas fa-pen"></i> Edit Contact page</a>
        @endslot
    @endcomponent

    <div class="cms-stats">
        <div class="cms-stat"><span><i class="cms-dot primary"></i> New</span><b>{{ number_format($stats['new']) }}</b></div>
        <div class="cms-stat"><span><i class="cms-dot success"></i> All messages</span><b>{{ number_format($stats['total']) }}</b></div>
        <div class="cms-stat"><span><i class="cms-dot"></i> This month</span><b>{{ number_format($stats['thisMonth']) }}</b></div>
    </div>

    <div class="cms-card flush">
        <form method="GET" class="cms-toolbar" role="search">
            <div class="d-flex flex-wrap align-items-center" style="gap:8px;flex:1">
                <div class="cms-search">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, phone, email or text" aria-label="Search messages">
                </div>
                <select name="status" class="form-control" style="width:auto" aria-label="Status" onchange="this.form.submit()">
                    <option value="">All messages</option>
                    <option value="new" {{ request('status') === 'new' ? 'selected' : '' }}>New</option>
                    <option value="read" {{ request('status') === 'read' ? 'selected' : '' }}>Read</option>
                </select>
                <button type="submit" class="btn btn-light">Search</button>
                @if ($filtering)<a href="{{ route('admin.messages.index') }}" class="btn btn-link px-2">Clear</a>@endif
            </div>
            <span class="cms-count">{{ number_format($messages->total()) }} {{ $filtering ? 'matching' : 'total' }}</span>
        </form>

        @if ($messages->isEmpty())
            <div class="cms-empty">
                <div class="icon"><i class="fas fa-inbox"></i></div>
                @if ($filtering)
                    <h3>No matching messages</h3>
                    <p>Try a different search.</p>
                    <a href="{{ route('admin.messages.index') }}" class="btn btn-light">Clear search</a>
                @else
                    <h3>No messages yet</h3>
                    <p class="mb-0">Messages sent from the <a href="{{ route('contact') }}" target="_blank" rel="noopener">Contact page</a> will appear here.</p>
                @endif
            </div>
        @else
            <div class="cms-table-wrap">
                <table class="cms-table msg-table">
                    <thead><tr><th>From</th><th>Message</th><th>Received</th><th class="cms-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($messages as $m)
                            <tr class="{{ $m->isNew() ? 'is-new' : '' }}">
                                <td style="min-width:180px">
                                    <a href="{{ route('admin.messages.show', $m->id) }}" class="msg-from">
                                        @if ($m->isNew())<span class="msg-dot" title="New"></span><span class="sr-only">New:</span>@endif
                                        {{ $m->name }}
                                    </a>
                                    <div class="msg-contact">{{ $m->phone ?: '' }}{{ $m->phone && $m->email ? ' · ' : '' }}{{ $m->email ?: '' }}</div>
                                </td>
                                <td>
                                    <a href="{{ route('admin.messages.show', $m->id) }}" class="msg-snippet">
                                        @if ($m->subject)<b>{{ $m->subject }}</b> — @endif{{ \Illuminate\Support\Str::limit($m->message, 110) }}
                                    </a>
                                </td>
                                <td class="muted" style="white-space:nowrap" title="{{ $m->created_at }}">{{ $m->created_at ? $m->created_at->format('d M Y, g:i A') : '—' }}</td>
                                <td class="cms-col-actions" style="white-space:nowrap">
                                    <a href="{{ route('admin.messages.show', $m->id) }}" class="cms-icon-btn" title="Open" aria-label="Open message from {{ $m->name }}"><i class="fas fa-envelope-open"></i></a>
                                    <form method="POST" action="{{ route('admin.messages.destroy', $m->id) }}" class="d-inline"
                                        data-confirm-title="Delete message?" data-confirm="The message from {{ $m->name }} will be deleted." data-confirm-button="Delete">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="cms-icon-btn danger" title="Delete" aria-label="Delete message from {{ $m->name }}"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($messages->hasPages())
                <div class="cms-card-foot">
                    <span>Showing {{ $messages->firstItem() }}–{{ $messages->lastItem() }} of {{ number_format($messages->total()) }}</span>
                    {{ $messages->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
<style>
    .msg-table tr.is-new td { background: #f4fbfe; }
    .msg-from { display: inline-flex; align-items: center; gap: 8px; font-weight: 600; color: var(--cms-text); }
    .msg-table tr.is-new .msg-from { font-weight: 700; }
    .msg-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--cms-primary, #02b3e4); flex: 0 0 8px; }
    .msg-contact { font-size: 12.5px; color: var(--cms-muted); margin-top: 2px; }
    .msg-snippet { color: var(--cms-muted); }
    .msg-snippet b { color: var(--cms-text); font-weight: 600; }
    .msg-table tr.is-new .msg-snippet { color: var(--cms-text); }
</style>
@endsection
