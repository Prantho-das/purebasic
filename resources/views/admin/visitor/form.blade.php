@extends('layouts.admin')
{{-- Add / edit a download link (table visitors), listed on the website's Books page. A new image replaces the shown one; the old file stays on disk. --}}
@php
    $editing = (bool) $link->id;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback d-block">' . e($errors->first($f)) . '</div>' : ''; };
    $image = $link->image ? asset('uploads/user/' . $link->image) : null;
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit download link' : 'Add download link',
        'sub' => $editing ? $link->name . ' · #' . $link->id : 'Listed on the website’s Books page',
    ])
        <a href="{{ url('/admin/books') }}" class="btn btn-secondary btn-sm">Back to downloads</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($editing && (int) $link->status === 0)
        <div class="alert alert-warning" role="alert">This link is archived, so students don't see it. Restore it from the Archived tab.</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $editing ? route('downloads.update', $link->id) : route('books.store') }}" enctype="multipart/form-data" class="ad-form" novalidate>
        @csrf
        <div class="ad-grid-main">
            <section class="ad-card" aria-labelledby="sec-l">
                <div class="ad-card__head"><h2 class="ad-card__title" id="sec-l">Link</h2></div>
                <div class="ad-card__body">
                    <div class="form-group">
                        <label for="l-name">Name</label>
                        <input id="l-name" name="name" type="text" maxlength="255" required class="form-control{{ $err('name') }}" value="{{ old('name', $link->name) }}" placeholder="e.g. Pharmacology lecture notes">
                        {!! $msg('name') !!}
                    </div>
                    <div class="form-group">
                        <label for="l-url">Download address</label>
                        <input id="l-url" name="url" type="text" inputmode="url" maxlength="255" required class="form-control{{ $err('url') }}" value="{{ old('url', $link->url) }}" placeholder="https://drive.google.com/…">
                        {!! $msg('url') !!}
                    </div>
                    <div class="form-group">
                        <label for="l-sl">Order <span class="text-muted">(optional)</span></label>
                        <input id="l-sl" name="sl" type="text" inputmode="numeric" class="form-control{{ $err('sl') }}" value="{{ old('sl', $link->sl) }}" style="max-width: 140px">
                        <small class="form-text text-muted">Lower numbers are listed first.</small>
                        {!! $msg('sl') !!}
                    </div>
                    <div class="ad-cat-image">
                        <img data-image-preview alt="" class="is-cover" src="{{ $image ?: asset('assets/images/placeholder.svg') }}"
                             onerror="this.onerror=null;this.src='{{ asset('assets/images/placeholder.svg') }}'">
                        <div>
                            <label for="l-image">Cover image <span class="text-muted">(optional)</span></label>
                            <input id="l-image" name="image" type="file" accept="image/*" class="form-control-file{{ $err('image') }}" data-image-input>
                            <small class="form-text text-muted">JPG, PNG, GIF or WebP, up to 4 MB. Without one, the website draws a coloured cover.@if($image) Leave empty to keep the current image.@endif</small>
                            {!! $msg('image') !!}
                        </div>
                    </div>
                </div>
            </section>
            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save' : 'Add link' }}</button>
                    </div>
                </section>
            </aside>
        </div>
    </form>
@endsection
