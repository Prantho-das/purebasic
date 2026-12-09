@extends('layouts.admin')
{{-- Add / edit a course category (Admin\BatchCategoryController). The address name is made from the name when left blank. --}}
@php
    $editing = (bool) $category->id;
    $types = \App\Http\Controllers\Admin\BatchCategoryController::TYPES;
    $v = function ($f) use ($category) { return old($f, $category->$f); };
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback">' . e($errors->first($f)) . '</div>' : ''; };
    $statusOn = (bool) old('status', $editing ? $category->status : 1);
    if ($errors->any() && !old('status')) { $statusOn = false; }
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit category' : 'Add category',
        'sub' => $editing ? $category->name . ' · #' . $category->id : 'Course cards are grouped by categories on the website',
    ])
        <a href="{{ route('admin.batch-categories.index') }}" class="btn btn-secondary btn-sm">Back to categories</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $editing ? route('admin.batch-categories.update', $category->id) : route('admin.batch-categories.store') }}"
          enctype="multipart/form-data" class="ad-form" novalidate>
        @csrf
        @if($editing) @method('PUT') @endif
        @if(!$editing && !empty($for))
            <input type="hidden" name="for_id" value="{{ $for->id }}">
            <div class="alert alert-info" role="status">
                This creates category no. {{ $for->id }}, which {{ number_format($for->cards) }} course {{ str_plural('card', $for->cards) }} already use
                (e.g. {{ implode(', ', array_map(function ($t) { return str_limit($t, 40); }, $for->samples)) }}). Give it the name students should see.
            </div>
        @endif
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-main">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-main">Category</h2></div>
                    <div class="ad-card__body">
                        <div class="form-row">
                            <div class="form-group col-md-7">
                                <label for="c-name">Name</label>
                                <input id="c-name" name="name" type="text" maxlength="100" required class="form-control{{ $err('name') }}" value="{{ $v('name') }}" data-slug-source>
                                {!! $msg('name') !!}
                            </div>
                            <div class="form-group col-md-5">
                                <label for="c-slug">Address name <span class="text-muted">(optional)</span></label>
                                <input id="c-slug" name="slug" type="text" maxlength="100" class="form-control{{ $err('slug') }}" value="{{ $v('slug') }}" data-slug-target aria-describedby="c-slug-help">
                                <small id="c-slug-help" class="form-text text-muted">Lowercase words with dashes. Made from the name if left blank.</small>
                                {!! $msg('slug') !!}
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="c-type">Type</label>
                                <select id="c-type" name="type" class="form-control{{ $err('type') }}">
                                    @foreach($types as $key => $label)
                                        <option value="{{ $key }}" @if($v('type') === $key) selected @endif>{{ $label }}</option>
                                    @endforeach
                                </select>
                                {!! $msg('type') !!}
                            </div>
                            <div class="form-group col-md-4">
                                <label for="c-parent">Parent category <span class="text-muted">(optional)</span></label>
                                <select id="c-parent" name="parent_id" class="form-control{{ $err('parent_id') }}">
                                    <option value="">None (top level)</option>
                                    @foreach($parents as $p)
                                        <option value="{{ $p->id }}" @if((string) $v('parent_id') === (string) $p->id) selected @endif>{{ $p->name }}{{ $p->status ? '' : ' (inactive)' }}</option>
                                    @endforeach
                                </select>
                                {!! $msg('parent_id') !!}
                            </div>
                            <div class="form-group col-md-4">
                                <label for="c-fee">Fee range <span class="text-muted">(optional)</span></label>
                                <input id="c-fee" name="fee_range" type="text" maxlength="50" class="form-control{{ $err('fee_range') }}" value="{{ $v('fee_range') }}" placeholder="e.g. 5,000–10,000 BDT">
                                {!! $msg('fee_range') !!}
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label for="c-desc">Description <span class="text-muted">(optional)</span></label>
                            <textarea id="c-desc" name="description" rows="3" maxlength="2000" class="form-control{{ $err('description') }}">{{ $v('description') }}</textarea>
                            <small class="form-text text-muted">For your team; the website doesn't show it yet.</small>
                            {!! $msg('description') !!}
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-img">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-img">Image <span class="text-muted">(optional)</span></h2></div>
                    <div class="ad-card__body">
                        <div class="ad-cat-image">
                            <img data-image-preview alt="" src="{{ $category->image ? asset('storage/' . $category->image) : asset('assets/images/placeholder.svg') }}">
                            <div>
                                <input id="c-image" name="image" type="file" accept="image/*" class="form-control-file{{ $err('image') }}" data-image-input>
                                <small class="form-text text-muted">JPG, PNG or WebP, up to 2 MB. The website doesn't show it yet.</small>
                                @if($errors->has('image'))<div class="invalid-feedback d-block">{{ $errors->first('image') }}</div>@endif
                                @if($category->image)
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="c-rm">
                                        <label class="form-check-label" for="c-rm">Remove the current image</label>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="status" value="1" id="c-status" @if($statusOn) checked @endif>
                            <label class="form-check-label" for="c-status"><strong>Active</strong></label>
                        </div>
                        <p class="ad-cell-sub mb-3">Switched off, the category is hidden on the website: no filter link on the courses page, no tab in the home page's categories section, and its page goes to All courses. Its course cards stay on the website.</p>
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save' : 'Add category' }}</button>
                    </div>
                </section>
                @if($editing)
                    <section class="ad-card">
                        <div class="ad-card__body">
                            <p class="mb-1"><strong>{{ $cardCount }}</strong> course {{ str_plural('card', $cardCount) }} @if($childCount) · <strong>{{ $childCount }}</strong> {{ str_plural('sub-category', $childCount) }}@endif</p>
                            <p class="ad-cell-sub mb-0">Website address: <a href="{{ url('/batches/category/' . $category->id) }}" target="_blank" rel="noopener">/batches/category/{{ $category->id }}</a></p>
                        </div>
                    </section>
                @endif
            </aside>
        </div>
    </form>

    @if($editing && !$cardCount && !$childCount)
        <form method="post" action="{{ route('admin.batch-categories.destroy', $category->id) }}" class="ad-danger-zone"
              data-confirm="Delete the category “{{ $category->name }}”? No course card uses it. Its image file is kept." data-confirm-label="Delete">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-link text-danger px-0">Delete this category</button>
        </form>
    @endif
@endsection

@section('admin_js')
<script>
(function () {
    // Suggest the address name from the name until it is typed by hand.
    var name = document.querySelector('[data-slug-source]');
    var slug = document.querySelector('[data-slug-target]');
    var touched = slug.value !== '';
    function slugify(s) { return s.toLowerCase().normalize('NFKD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 100); }
    slug.addEventListener('input', function () { touched = slug.value !== ''; });
    name.addEventListener('input', function () { if (!touched) { slug.value = slugify(name.value); } });

    var input = document.querySelector('[data-image-input]');
    var preview = document.querySelector('[data-image-preview]');
    input.addEventListener('change', function () {
        var f = input.files && input.files[0];
        if (!f) { return; }
        var r = new FileReader();
        r.onload = function (e) { preview.src = e.target.result; };
        r.readAsDataURL(f);
    });
})();
</script>
@endsection
