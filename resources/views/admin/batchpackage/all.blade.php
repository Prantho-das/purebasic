@extends('layouts.admin')
{{-- Course cards (batchpackages): what the website shows for each batch. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Course cards',
        'sub' => number_format($datas->total()) . ' ' . str_plural('card', $datas->total()) . ' · "Shown" cards appear on the website',
    ])
        <a href="{{ url('/admin/batchPackage/create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1" aria-hidden="true"></i>New course card</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/batchPackage') }}">
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-search">Title</label>
                <input id="f-search" class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder="Part of the title">
            </div>
            <div class="ad-filters__field">
                <label for="f-shown">On the website</label>
                <select id="f-shown" name="shown" class="form-control">
                    <option value="">Any</option>
                    <option value="1" @if(request('shown') === '1') selected @endif>Shown</option>
                    <option value="0" @if(request('shown') === '0') selected @endif>Hidden</option>
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-category">Category</label>
                <select id="f-category" name="category" class="form-control">
                    <option value="">Any</option>
                    @foreach($categories as $catId => $catName)
                        <option value="{{ $catId }}" @if((string) request('category') === (string) $catId) selected @endif>{{ $catName }}</option>
                    @endforeach
                    @if(ctype_digit((string) request('category')) && !isset($categories[(int) request('category')]))
                        <option value="{{ (int) request('category') }}" selected>{{ (int) request('category') ? 'Category #' . (int) request('category') : 'No category' }}</option>
                    @endif
                </select>
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if(request('search') || request('shown') !== null && request('shown') !== '' || request('category') !== null && request('category') !== '')
                    <a class="btn btn-secondary" href="{{ url('/admin/batchPackage') }}">Clear</a>
                @endif
            </div>
        </form>

        @if($datas->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-id-card', 'title' => 'No course cards match'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Course card</th>
                        <th>Category</th>
                        <th>Website</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($datas as $data)
                        <tr>
                            <td>
                                <div class="ad-person">
                                    <img class="ad-thumb" alt="" loading="lazy"
                                         src="{{ $data->coverUrl() ?: asset('assets/images/placeholder.svg') }}">
                                    <div>
                                        <a class="ad-cell-main" href="{{ url('/admin/batchPackage/edit/' . $data->id) }}">{{ $data->title }}</a>
                                        <div class="ad-cell-sub">Batch #{{ $data->batch_id }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $categories[$data->batch_category] ?? 'Category #' . $data->batch_category }}</td>
                            <td>@include('admin.components.chip', $data->showing_status == 1 ? ['tone' => 'success', 'label' => 'Shown'] : ['tone' => 'neutral', 'label' => 'Hidden'])</td>
                            <td class="ad-col-actions">
                                <a href="{{ url('/admin/batchPackage/edit/' . $data->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                <a data-post data-confirm="Remove this course card from the list and the website? The record is kept." data-confirm-label="Remove"
                                   href="{{ url('/admin/batchPackage/delete/' . $data->id) }}" class="btn btn-secondary btn-sm" title="Remove">
                                    <i class="fas fa-archive" aria-hidden="true"></i><span class="sr-only">Remove</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($datas->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($datas->firstItem()) }}–{{ number_format($datas->lastItem()) }} of {{ number_format($datas->total()) }}</span>
                    {{ $datas->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
