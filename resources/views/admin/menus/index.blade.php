@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<style>
    .cms-row-off td > * { opacity: .55; }
    .cms-row-off td:nth-child(1) > *, .cms-row-off td:nth-child(4) > *, .cms-row-off td:nth-child(5) > *, .cms-row-off td:last-child > * { opacity: 1; }
    .cms-col-order { width: 92px; white-space: nowrap; }
    .menu-move { display: flex; align-items: center; gap: 4px; }
    .menu-move form { margin: 0; }
    .menu-move .cms-icon-btn { width: 30px; height: 30px; }
    .menu-move .cms-icon-btn:disabled { opacity: .3; cursor: default; pointer-events: none; }
    tr:target td { background: var(--cms-primary-soft); transition: background 1.5s; }
</style>
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Menu', 'crumbs' => ['Menu' => null],
        'subtitle' => 'Navigation links shown in the website header and footer. Sub-items appear as dropdowns.'])
        @slot('actions')
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-light"><i class="fas fa-external-link-alt"></i> View website</a>
            <a href="{{ route('admin.menus.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add menu item</a>
        @endslot
    @endcomponent

    @if ($total > 0)
        <div class="cms-help">
            <strong>Who sees it:</strong> <em>Everyone</em>, <em>Logged out</em> (only visitors who aren’t logged in, e.g. Login or Register)
            or <em>Logged in</em> (only students who are logged in). Changing it saves at once.
        </div>
    @endif

    @if ($total === 0)
        <div class="cms-card">
            <div class="cms-empty">
                <div class="icon"><i class="fas fa-bars"></i></div>
                <h3>No menu items yet</h3>
                <p>Add the first link for the website navigation.</p>
                <a href="{{ route('admin.menus.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add menu item</a>
            </div>
        </div>
    @endif

    @foreach ($locations as $key => $loc)
        @php $items = $menus->get($key, collect()); @endphp
        @if ($items->isEmpty() && in_array($key, ['sidebar', 'other']))
            @continue
        @endif
        @if ($total > 0)
        <div class="cms-card flush">
            <div class="cms-card-head">
                <div>
                    <h2 class="cms-card-title"><i class="fas {{ $loc['icon'] }}"></i> {{ $loc['label'] }}</h2>
                    <div class="cms-hint mt-0">{{ $loc['hint'] }}</div>
                </div>
                <a href="{{ route('admin.menus.create', ['type' => $key]) }}" class="btn btn-sm btn-light"><i class="fas fa-plus"></i> Add to {{ strtolower($loc['label']) }}</a>
            </div>
            @if ($items->isEmpty())
                <div class="cms-empty py-4"><p class="mb-0">No items in this menu.</p></div>
            @else
                <div class="cms-table-wrap">
                    <table class="cms-table">
                        <thead><tr><th class="cms-col-order">Order</th><th>Item</th><th>Sub-items</th><th>Who sees it</th><th>Status</th><th class="cms-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                            @foreach ($items as $item)
                                @include('admin.menus._row', ['item' => $item, 'depth' => 0, 'isFirst' => $loop->first, 'isLast' => $loop->last])
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
        @endif
    @endforeach
</div>
<style>
    .menu-vis-form { margin: 0; }
    .cms-page .menu-vis-select { min-height: 32px; height: 32px; padding: 2px 8px; font-size: 13px; width: auto; min-width: 120px; }
    .cms-page .menu-vis-select.is-guest { border-color: #fedf89; background-color: #fffaeb; color: #b54708; }
    .cms-page .menu-vis-select.is-student { border-color: #abefc6; background-color: #ecfdf3; color: #067647; }
</style>
@endsection
