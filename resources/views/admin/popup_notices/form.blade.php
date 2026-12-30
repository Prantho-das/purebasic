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
        'subtitle' => 'Shown on the homepage. Visitors can close it; it comes back on their next visit until it has been shown the set number of times that day.'])
    @endcomponent

    <form method="post" enctype="multipart/form-data" novalidate action="{{ $isNew ? route('admin.popup-notices.store') : route('admin.popup-notices.update', $popup->id) }}">
        @csrf
        <div class="row">
            <div class="col-xl-8">
                <section class="cms-card">
                    <h2 class="cms-card-title">Notice</h2>
                    <div class="cms-field">
                        <label for="pn-title">Heading <span class="cms-req">*</span></label>
                        <input id="pn-title" name="title" maxlength="150" required class="form-control{{ $err('title') }}" value="{{ old('title', $popup->title) }}" placeholder="e.g. Admission open for the 69th batch">
                        @if($errors->has('title'))<div class="cms-error">{{ $errors->first('title') }}</div>@endif
                    </div>
                    <div class="cms-field">
                        <label for="pn-body">Message</label>
                        <textarea id="pn-body" name="body" class="form-control{{ $err('body') }}" data-rich-text="160">{{ old('body', $popup->body) }}</textarea>
                        @if($errors->has('body'))<div class="cms-error">{{ $errors->first('body') }}</div>@endif
                    </div>
                    <div class="cms-field">
                        <label for="pn-image">Picture <span class="text-muted font-weight-normal">(optional, up to 3 MB)</span></label>
                        @if($img)
                            <div class="mb-2"><img src="{{ $img }}" alt="" style="max-height:140px;border-radius:8px;border:1px solid var(--cms-border)"></div>
                            <label class="cms-check mb-2"><input type="checkbox" name="remove_image" value="1"><span>Remove this picture</span></label>
                        @endif
                        <input id="pn-image" type="file" name="image" accept="image/*" class="form-control-file{{ $err('image') }}">
                        @if($errors->has('image'))<div class="cms-error">{{ $errors->first('image') }}</div>@endif
                    </div>
                    <div class="row">
                        <div class="col-md-5 cms-field mb-md-0">
                            <label for="pn-btn">Button text <span class="text-muted font-weight-normal">(optional)</span></label>
                            <input id="pn-btn" name="button_text" maxlength="60" class="form-control{{ $err('button_text') }}" value="{{ old('button_text', $popup->button_text) }}" placeholder="e.g. Enroll now">
                        </div>
                        <div class="col-md-7 cms-field mb-0">
                            <label for="pn-link">Button link</label>
                            <input id="pn-link" name="button_link" maxlength="500" class="form-control{{ $err('button_link') }}" value="{{ old('button_link', $popup->button_link) }}" placeholder="/batches or https://…">
                            @if($errors->has('button_link'))<div class="cms-error">{{ $errors->first('button_link') }}</div>@endif
                        </div>
                    </div>
                </section>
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
