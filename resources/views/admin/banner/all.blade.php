@extends('layouts.admin')
{{-- Batch banners (one image per batch). Deleting keeps the image file and logs the row. --}}
@section('content')
    @component('admin.components.page-header', ['title' => 'Banners', 'sub' => number_format($datas->count()) . ' ' . str_plural('banner', $datas->count())])
        <a href="{{ url('/admin/banner/create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add banner</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-card">
        @if($datas->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-image', 'title' => 'No banners yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>Image</th><th>Batch</th><th>Status</th><th class="ad-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                    @foreach($datas as $b)
                        <tr>
                            <td><img class="ad-media-thumb" alt="" loading="lazy" src="{{ $b->image ? asset('uploads/banner/' . $b->image) : asset('assets/images/placeholder.svg') }}"
                                     onerror="this.onerror=null;this.src='{{ asset('assets/images/placeholder.svg') }}'"></td>
                            <td><span class="ad-cell-main">{{ $b->plan ?: ($b->batch_id ? 'Batch #' . $b->batch_id : 'No batch') }}</span><div class="ad-cell-sub tabular">#{{ $b->id }}</div></td>
                            <td>@include('admin.components.chip', $b->status ? ['tone' => 'success', 'label' => 'Active'] : ['tone' => 'neutral', 'label' => 'Inactive'])</td>
                            <td class="ad-col-actions">
                                <a href="{{ url('/admin/banner/edit/' . $b->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                <a data-post data-confirm="Delete this banner for “{{ $b->plan ?: 'batch #' . $b->batch_id }}”? The image file is kept." data-confirm-label="Delete"
                                   href="{{ url('/admin/banner/delete/' . $b->id) }}" class="btn btn-secondary btn-sm">Delete</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
