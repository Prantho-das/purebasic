@extends('layouts.admin')
{{-- Course categories (Admin\BatchCategoryController). Categories with visible course cards are the filter links on the
     website's courses page. A category used by course cards, or with sub-categories, can't be deleted. --}}
@php
    $types = \App\Http\Controllers\Admin\BatchCategoryController::TYPES;
    $tabUrl = function ($s) use ($q) { return route('admin.batch-categories.index') . '?' . http_build_query(array_filter(['q' => $q, 'status' => $s === 'all' ? null : $s])); };
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Categories',
        'sub' => 'Course cards are grouped by these on the website',
    ])
        <a href="{{ route('admin.batch-categories.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add category</a>
    @endcomponent

    @include('admin.inc.flash')

    @if($missing->isNotEmpty())
        <div class="alert alert-warning" role="alert">
            <strong>{{ number_format($missing->sum('cards')) }} course {{ str_plural('card', $missing->sum('cards')) }} use a category that doesn't exist</strong>,
            so they appear in no category on the website or in Homepage Sections. Create each one: it keeps its number, so those cards are in it straight away.
            <ul class="mb-0 mt-2 pl-3">
                @foreach($missing as $m)
                    <li class="mb-1">
                        Category no. {{ $m->id }}: {{ number_format($m->cards) }} {{ str_plural('card', $m->cards) }}
                        <span class="ad-cell-sub">(e.g. {{ implode(', ', array_map(function ($t) { return str_limit($t, 40); }, $m->samples)) }})</span>
                        <a href="{{ route('admin.batch-categories.create', ['for' => $m->id]) }}" class="btn btn-sm btn-primary ml-1">Create it</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <nav class="ad-tabs" aria-label="Category status">
        @foreach(['all' => ['All', $counts->all_n], 'active' => ['Active', $counts->active], 'inactive' => ['Inactive', $counts->inactive]] as $key => $t)
            <a href="{{ $tabUrl($key) }}" @if($status === $key) aria-current="page" @endif>{{ $t[0] }} <span class="ad-tabs__n">{{ number_format((int) $t[1]) }}</span></a>
        @endforeach
    </nav>

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ route('admin.batch-categories.index') }}">
            @if($status !== 'all')<input type="hidden" name="status" value="{{ $status }}">@endif
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Category</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="Name or address name">
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Search</button>
                @if($q !== '')<a class="btn btn-secondary" href="{{ $tabUrl($status) }}">Clear</a>@endif
            </div>
        </form>

        @if($categories->isEmpty())
            @include('admin.components.empty-state', [
                'icon' => 'fa-tags',
                'title' => $q !== '' ? 'No category matches "' . $q . '"' : ($status === 'all' ? 'No categories yet' : 'No ' . $status . ' categories'),
                'text' => $q === '' && $status === 'all' ? 'Add one, then choose it on each course card.' : null,
            ])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Fee range</th>
                        <th class="num" title="Course cards in this category (shown on the website / all)">Course cards</th>
                        <th>Status</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($categories as $c)
                        @php($cc = $cards->get($c->id))
                        @php($n = $cc ? (int) $cc->n : 0)
                        @php($kids = (int) ($children[$c->id] ?? 0))
                        <tr>
                            <td>
                                <a class="ad-cell-main" href="{{ route('admin.batch-categories.edit', $c->id) }}">{{ $c->name }}</a>
                                <div class="ad-cell-sub">
                                    /batches/category/{{ $c->id }}
                                    @if($c->parent) · under {{ $c->parent->name }}@endif
                                    @if($kids) · {{ $kids }} {{ str_plural('sub-category', $kids) }}@endif
                                </div>
                            </td>
                            <td>{{ $types[$c->type] ?? ($c->type ? ucfirst($c->type) : '—') }}</td>
                            <td>{{ $c->fee_range ?: '—' }}</td>
                            <td class="num">
                                @if($n){{ (int) $cc->shown }}<span class="ad-cell-sub"> / {{ $n }}</span>@else<span class="ad-zero">0</span>@endif
                            </td>
                            <td>@include('admin.components.chip', $c->status ? ['tone' => 'success', 'label' => 'Active'] : ['tone' => 'neutral', 'label' => 'Inactive'])</td>
                            <td class="ad-col-actions">
                                <a href="{{ route('admin.batch-categories.edit', $c->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                @if(!$n && !$kids)
                                    <form method="post" action="{{ route('admin.batch-categories.destroy', $c->id) }}" class="d-inline"
                                          data-confirm="Delete the category “{{ $c->name }}”? No course card uses it. Its image file is kept." data-confirm-label="Delete">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-secondary btn-sm">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($categories->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($categories->firstItem()) }}–{{ number_format($categories->lastItem()) }} of {{ number_format($categories->total()) }}</span>
                    {{ $categories->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
