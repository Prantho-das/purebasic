@extends('layouts.admin')
{{-- Add / edit a batch banner (table banners). A new image replaces the shown one; the old file stays on disk. --}}
@php
    $editing = (bool) $banner->id;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback d-block">' . e($errors->first($f)) . '</div>' : ''; };
    $selected = (string) old('batch_id', $banner->batch_id);
    $active = old('_token') ? old('status') : $banner->status;
    $image = $banner->image ? asset('uploads/banner/' . $banner->image) : null;
    $batchName = optional($batches->firstWhere('id', (int) $banner->batch_id))->plan;
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit banner' : 'Add banner',
        'sub' => $editing ? ($batchName ?: ($banner->batch_id ? 'Batch #' . $banner->batch_id : 'No batch')) . ' · #' . $banner->id : 'An image that links to a batch',
    ])
        <a href="{{ url('/admin/banner') }}" class="btn btn-secondary btn-sm">Back to banners</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ url($editing ? '/admin/banner/edit/' . $banner->id : '/admin/banner/create') }}" enctype="multipart/form-data" class="ad-form" novalidate>
        @csrf
        <div class="ad-grid-main">
            <section class="ad-card" aria-labelledby="sec-b">
                <div class="ad-card__head"><h2 class="ad-card__title" id="sec-b">Banner</h2></div>
                <div class="ad-card__body">
                    <div class="ad-cat-image">
                        <img data-image-preview alt="" src="{{ $image ?: asset('assets/images/placeholder.svg') }}"
                             onerror="this.onerror=null;this.src='{{ asset('assets/images/placeholder.svg') }}'">
                        <div>
                            <label for="b-image">Image @if($editing && $image)<span class="text-muted">(optional)</span>@endif</label>
                            <input id="b-image" name="image" type="file" accept="image/*" class="form-control-file{{ $err('image') }}" data-image-input>
                            <small class="form-text text-muted">JPG, PNG, GIF or WebP, up to 4 MB.@if($editing && $image) Leave empty to keep the current image.@endif</small>
                            {!! $msg('image') !!}
                        </div>
                    </div>
                    <div class="form-group mt-3">
                        <label for="b-batch">Links to batch <span class="text-muted">(optional)</span></label>
                        <select id="b-batch" name="batch_id" class="form-control{{ $err('batch_id') }}">
                            <option value="">No link</option>
                            @foreach($batches as $b)
                                <option value="{{ $b->id }}" @if($selected === (string) $b->id) selected @endif>{{ $b->plan }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Clicking the banner opens this batch's page.</small>
                        {!! $msg('batch_id') !!}
                    </div>
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="status" value="1" id="b-status" @if($active) checked @endif>
                        <label class="form-check-label" for="b-status">Active</label>
                    </div>
                </div>
            </section>
            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        <p class="ad-cell-sub mb-3">The current home page doesn't show banners.</p>
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save' : 'Add banner' }}</button>
                    </div>
                </section>
            </aside>
        </div>
    </form>

    @if($editing)
        <form method="post" action="{{ url('/admin/banner/delete/' . $banner->id) }}" class="ad-danger-zone"
              data-confirm="Delete this banner? The image file is kept." data-confirm-label="Delete">
            @csrf
            <button type="submit" class="btn btn-link text-danger px-0">Delete this banner</button>
        </form>
    @endif
@endsection
