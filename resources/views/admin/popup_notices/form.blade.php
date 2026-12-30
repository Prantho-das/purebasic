@extends('layouts.admin')
{{-- New / edit a homepage popup notice. --}}
@php
    $isNew = !$popup->id;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $img = \App\Support\PopupNotice::imageUrl($popup);
@endphp
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => $isNew ? 'New popup notice' : $popup->title,
        'crumbs' => ['Popup notice' => route('admin.popup-notices.index'), ($isNew ? 'New' : 'Edit') => null],
        'subtitle' => 'A picture shown on the homepage. Visitors can close it; it comes back on their next visit until it has been shown the set number of times that day.'])
    @endcomponent

    <form method="post" enctype="multipart/form-data" novalidate action="{{ $isNew ? route('admin.popup-notices.store') : route('admin.popup-notices.update', $popup->id) }}">
        @csrf
        <div class="row">
            <div class="col-xl-8">
                <section class="cms-card">
                    <h2 class="cms-card-title">Popup picture</h2>
                    <div class="cms-field">
                        <label for="pn-image">Picture @if(!$img)<span class="cms-req">*</span>@endif</label>
                        <div class="pn-drop{{ $errors->has('image') ? ' is-invalid' : '' }}">
                            <div class="pn-preview" data-pn-preview @if(!$img) hidden @endif>
                                <img src="{{ $img }}" alt="" data-pn-preview-img>
                            </div>
                            <div class="pn-empty" data-pn-empty @if($img) hidden @endif>
                                <i class="fas fa-image" aria-hidden="true"></i>
                                <span>Choose the picture visitors will see</span>
                            </div>
                            <input id="pn-image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" class="form-control-file" @if(!$img) required @endif>
                        </div>
                        <div class="cms-hint">Only the picture is shown, so put the full message on it. JPG, PNG, WEBP or GIF, up to 3 MB.
                            Best size: 1080 × 1350 px (portrait) or 1080 × 1080 px (square). @if($img)Choose a new file to replace the current picture.@endif</div>
                        @if($errors->has('image'))<div class="cms-error">{{ $errors->first('image') }}</div>@endif
                    </div>
                    <div class="cms-field">
                        <label for="pn-title">Name <span class="cms-req">*</span></label>
                        <input id="pn-title" name="title" maxlength="150" required class="form-control{{ $err('title') }}" value="{{ old('title', $popup->title) }}" placeholder="e.g. Admission open for the 69th batch">
                        <div class="cms-hint">Not shown on the picture. It names the popup here, and screen readers read it out to blind visitors.</div>
                        @if($errors->has('title'))<div class="cms-error">{{ $errors->first('title') }}</div>@endif
                    </div>
                    <div class="cms-field mb-0">
                        <label for="pn-link">Link when the picture is clicked <span class="text-muted font-weight-normal">(optional)</span></label>
                        <input id="pn-link" name="button_link" maxlength="500" class="form-control{{ $err('button_link') }}" value="{{ old('button_link', $popup->button_link) }}" placeholder="/batches or https://…">
                        <div class="cms-hint">Leave empty if the picture should not open anything.</div>
                        @if($errors->has('button_link'))<div class="cms-error">{{ $errors->first('button_link') }}</div>@endif
                    </div>
                </section>
                <style>
                    .pn-drop { border: 2px dashed var(--cms-border, #d0d5dd); border-radius: 12px; padding: 16px; background: #f9fafb; text-align: center; }
                    .pn-drop.is-invalid { border-color: #f04438; }
                    .pn-preview { margin-bottom: 12px; }
                    .pn-preview img { max-width: 100%; max-height: 320px; border-radius: 10px; box-shadow: 0 6px 20px rgba(16, 24, 40, .15); }
                    .pn-empty { display: flex; flex-direction: column; align-items: center; gap: 6px; color: #667085; padding: 18px 0 12px; }
                    .pn-empty i { font-size: 32px; color: #98a2b3; }
                    .pn-drop input { margin: 0 auto; max-width: 260px; }
                </style>
                <script>
                    document.getElementById('pn-image').addEventListener('change', function () {
                        var f = this.files && this.files[0];
                        if (!f) return;
                        var box = document.querySelector('[data-pn-preview]'), img = document.querySelector('[data-pn-preview-img]');
                        img.src = URL.createObjectURL(f);
                        box.hidden = false;
                        document.querySelector('[data-pn-empty]').hidden = true;
                    });
                </script>
            </div>
            <div class="col-xl-4">
                <section class="cms-card">
                    <h2 class="cms-card-title">When and how often</h2>
                    <div class="cms-field">
                        <label for="pn-times">Times a day for each visitor <span class="cms-req">*</span></label>
                        <input id="pn-times" type="number" name="times_per_day" min="1" max="{{ \App\Support\PopupNotice::MAX_TIMES }}" required style="max-width:120px"
                               class="form-control{{ $err('times_per_day') }}" value="{{ old('times_per_day', $popup->times_per_day) }}">
                        <div class="cms-hint">Default 3. Counted on each visitor’s phone or computer, and starts again every day.</div>
                        @if($errors->has('times_per_day'))<div class="cms-error">{{ $errors->first('times_per_day') }}</div>@endif
                    </div>
                    <div class="cms-field">
                        <label for="pn-aud">Shown to</label>
                        <select id="pn-aud" name="audience" class="form-control">
                            @foreach(\App\Support\PopupNotice::AUDIENCES as $k => $label)
                                <option value="{{ $k }}" @if(old('audience', $popup->audience) === $k) selected @endif>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 cms-field">
                            <label for="pn-from">From</label>
                            <input id="pn-from" type="date" name="starts_on" class="form-control{{ $err('starts_on') }}" value="{{ old('starts_on', $popup->starts_on) }}">
                        </div>
                        <div class="col-6 cms-field">
                            <label for="pn-to">Until <span class="text-muted font-weight-normal">(optional)</span></label>
                            <input id="pn-to" type="date" name="ends_on" class="form-control{{ $err('ends_on') }}" value="{{ old('ends_on', $popup->ends_on) }}">
                        </div>
                    </div>
                    @if($errors->has('ends_on'))<div class="cms-error mb-2">{{ $errors->first('ends_on') }}</div>@endif
                    <label class="cms-check">
                        <input type="checkbox" name="is_active" value="1" @if($errors->any() ? old('is_active') : ($isNew ? 1 : $popup->is_active)) checked @endif>
                        <span>Switched on<small>Untick to keep it without showing it.</small></span>
                    </label>
                </section>
            </div>
        </div>
        <div class="cms-savebar">
            <a href="{{ route('admin.popup-notices.index') }}" class="btn btn-light">Cancel</a>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> {{ $isNew ? 'Create popup notice' : 'Save changes' }}</button>
        </div>
    </form>
</div>
@endsection
