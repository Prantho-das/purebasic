@extends('layouts.admin')
{{-- Add / edit a book (table books): a title and a cover photo, used by homepage sections and menus. A new photo replaces the shown one; the old file stays on disk. --}}
@php
    $editing = (bool) $book->id;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback d-block">' . e($errors->first($f)) . '</div>' : ''; };
    $hasPhoto = $editing && $book->name;
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit book' : 'Add book',
        'sub' => $editing ? $book->display_name . ' · #' . $book->id : 'Shown in homepage sections and menus that list books',
    ])
        <a href="{{ route('book.index') }}" class="btn btn-secondary btn-sm">Back to books</a>
    @endcomponent

    @include('admin.inc.flash')
    @if(!empty($needsMigration))
        <div class="alert alert-warning" role="alert"><strong>Database update needed.</strong> Book titles can be saved only after running <code>php artisan migrate</code> on this server.</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $editing ? route('book.update', $book->id) : route('book.store') }}" enctype="multipart/form-data" class="ad-form" novalidate>
        @csrf
        <div class="ad-grid-main">
            <section class="ad-card" aria-labelledby="sec-b">
                <div class="ad-card__head"><h2 class="ad-card__title" id="sec-b">Book</h2></div>
                <div class="ad-card__body">
                    <div class="form-group">
                        <label for="b-title">Title</label>
                        <input id="b-title" name="title" type="text" maxlength="255" required class="form-control{{ $err('title') }}" value="{{ old('title', $book->title) }}" placeholder="e.g. Oral Pathology Notes">
                        {!! $msg('title') !!}
                    </div>
                    <div class="ad-cat-image">
                        <img data-image-preview alt="" class="is-cover" src="{{ $hasPhoto ? $book->image_url : asset('assets/images/placeholder.svg') }}"
                             onerror="this.onerror=null;this.src='{{ asset('assets/images/placeholder.svg') }}'">
                        <div>
                            <label for="b-photo">Cover photo @if($hasPhoto)<span class="text-muted">(optional)</span>@endif</label>
                            <input id="b-photo" name="photo" type="file" accept="image/*" class="form-control-file{{ $err('photo') }}" data-image-input>
                            <small class="form-text text-muted">JPG, PNG, GIF or WebP, up to 2 MB.@if($hasPhoto) Leave empty to keep the current photo.@endif</small>
                            {!! $msg('photo') !!}
                        </div>
                    </div>
                </div>
            </section>
            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        @if($editing && $book->created_at)
                            <p class="ad-cell-sub mb-1">Added</p>
                            <p class="mb-3 tabular">{{ $book->created_at->format('j M Y') }}</p>
                        @endif
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save' : 'Add book' }}</button>
                    </div>
                </section>
            </aside>
        </div>
    </form>

    @if($editing)
        <form method="post" action="{{ route('book.delete', $book->id) }}" class="ad-danger-zone"
              data-confirm="Delete “{{ $book->display_name }}”? Any homepage section or menu that uses it will lose it. The cover file is kept." data-confirm-label="Delete">
            @csrf
            <button type="submit" class="btn btn-link text-danger px-0">Delete this book</button>
        </form>
    @endif
@endsection
