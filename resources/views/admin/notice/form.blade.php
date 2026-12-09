@extends('layouts.admin')
{{-- Add / edit a notice (NoticController). A batch notice reaches that batch's students; a website notice is the public one. --}}
@php
    $editing = $data->exists;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback d-block">' . e($errors->first($f)) . '</div>' : ''; };
    $audience = old('audience', 'batches');
    $picked = array_map('strval', (array) old('batch', []));
    $markUnread = $errors->any() ? (bool) old('mark_unread') : true;
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit notice' : 'Add notice',
        'sub' => $editing ? str_limit($data->name, 80) . ' · #' . $data->id : 'Batch notices reach that batch’s students; a website notice is shown to everyone',
    ])
        <a href="{{ url('/admin/all/notice') }}" class="btn btn-secondary btn-sm">Back to notices</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $editing ? url('/admin/update/notice') : url('/admin/upload/notice') }}" class="ad-form" novalidate>
        @csrf
        @if($editing)<input type="hidden" name="id" value="{{ $data->id }}">@endif
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-notice">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-notice">Notice</h2></div>
                    <div class="ad-card__body">
                        <div class="form-group">
                            <label for="n-title">Title</label>
                            <input id="n-title" name="title" type="text" maxlength="255" required class="form-control{{ $err('title') }}" value="{{ old('title', $data->name) }}">
                            {!! $msg('title') !!}
                        </div>
                        <div class="form-group">
                            <label for="n-text">Text <span class="text-muted">(optional)</span></label>
                            <textarea id="n-text" name="notic" rows="6" class="form-control{{ $err('notic') }}" data-rich-text="240">{{ old('notic', $editing ? \App\Support\RichText::show($data->notice) : '') }}</textarea>
                            <small class="form-text text-muted">Bold, lists and links show on the students' Notices page. The home page shows the text only.</small>
                            {!! $msg('notic') !!}
                        </div>
                        <div class="form-group mb-0">
                            <label for="n-link">Link <span class="text-muted">(optional)</span></label>
                            <input id="n-link" name="link" type="text" inputmode="url" maxlength="1000" class="form-control{{ $err('link') }}" value="{{ old('link', $data->link) }}" placeholder="https://">
                            <small class="form-text text-muted">Shown as a button under the notice, e.g. a Zoom class or a PDF.</small>
                            {!! $msg('link') !!}
                        </div>
                    </div>
                </section>

                @unless($editing)
                    <section class="ad-card" aria-labelledby="sec-to">
                        <div class="ad-card__head"><h2 class="ad-card__title" id="sec-to">Send to</h2></div>
                        <div class="ad-card__body">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="audience" id="n-aud-b" value="batches" @if($audience === 'batches') checked @endif data-audience>
                                <label class="form-check-label" for="n-aud-b"><strong>Students of these batches</strong></label>
                            </div>
                            <div class="ad-check-list mt-2 mb-3{{ $errors->has('batch') ? ' is-invalid' : '' }}" data-batch-list role="group" aria-label="Batches">
                                <input type="search" class="form-control form-control-sm mb-2" placeholder="Filter batches" aria-label="Filter batches" data-batch-filter>
                                @foreach($batches as $b)
                                    <div class="form-check" data-batch-name="{{ strtolower($b->plan) }}">
                                        <input class="form-check-input" type="checkbox" name="batch[]" value="{{ $b->id }}" id="n-b{{ $b->id }}" @if(in_array((string) $b->id, $picked, true)) checked @endif>
                                        <label class="form-check-label" for="n-b{{ $b->id }}">{{ $b->plan }} <span class="text-muted">#{{ $b->id }}</span></label>
                                    </div>
                                @endforeach
                            </div>
                            {!! $msg('batch') !!}
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="audience" id="n-aud-p" value="public" @if($audience === 'public') checked @endif data-audience>
                                <label class="form-check-label" for="n-aud-p"><strong>The website</strong> <span class="text-muted">(everyone)</span></label>
                            </div>
                            <p class="ad-cell-sub mb-0 mt-1">Each batch gets its own copy of the notice, so it can be edited or deleted per batch later.</p>
                        </div>
                    </section>
                @endunless
            </div>

            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        @if($editing)
                            <p class="ad-cell-sub mb-1">Sent to</p>
                            <p class="mb-3">{{ $data->batch_id === 'public' ? 'The website (everyone)' : ($data->batch->plan ?? $data->batch_name ?? 'Batch #' . $data->batch_id) }}</p>
                            <p class="ad-cell-sub mb-1">Read by</p>
                            <p class="mb-3 tabular">{{ number_format($readCount) }} {{ str_plural('student', $readCount) }}</p>
                            <div class="form-check mb-1">
                                <input class="form-check-input" type="checkbox" name="mark_unread" value="1" id="n-unread" @if($markUnread) checked @endif>
                                <label class="form-check-label" for="n-unread"><strong>Show as new again</strong></label>
                            </div>
                            <p class="ad-cell-sub mb-3">Students who read it see it as unread after you save a change. Untick it for a small correction.</p>
                        @endif
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save' : 'Send notice' }}</button>
                    </div>
                </section>
            </aside>
        </div>
    </form>

    @if($editing)
        <form method="post" action="{{ url('/admin/delete/notice/' . $data->id) }}" class="ad-danger-zone"
              data-confirm="Delete “{{ str_limit($data->name, 60) }}”?{{ $readCount ? ' It disappears from students’ notices.' : '' }} The text is kept in the activity log." data-confirm-label="Delete">
            @csrf
            <button type="submit" class="btn btn-link text-danger px-0">Delete this notice</button>
        </form>
    @endif
@endsection

@section('admin_js')
<script>
(function () {
    var list = document.querySelector('[data-batch-list]');
    if (!list) { return; }
    var filter = list.querySelector('[data-batch-filter]');
    var radios = document.querySelectorAll('[data-audience]');
    function sync() {
        var on = document.getElementById('n-aud-b').checked;
        list.classList.toggle('is-disabled', !on);
        list.querySelectorAll('input[type=checkbox]').forEach(function (c) { c.disabled = !on; });
        filter.disabled = !on;
    }
    radios.forEach(function (r) { r.addEventListener('change', sync); });
    // Ticking a batch picks "Students of these batches".
    list.addEventListener('click', function () { if (filter.disabled) { document.getElementById('n-aud-b').checked = true; sync(); } });
    filter.addEventListener('input', function () {
        var q = filter.value.trim().toLowerCase();
        list.querySelectorAll('[data-batch-name]').forEach(function (row) { row.hidden = q !== '' && row.getAttribute('data-batch-name').indexOf(q) === -1; });
    });
    sync();
})();
</script>
@endsection
