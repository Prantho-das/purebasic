@extends('layouts.admin')
{{-- Add / edit one offline class. --}}
@php
    $isNew = !$class->id;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback">' . e($errors->first($f)) . '</div>' : ''; };
    $hm = function ($t) { return $t ? substr($t, 0, 5) : ''; };
@endphp
@section('content')
    @component('admin.components.page-header', ['title' => $isNew ? 'Add an offline class' : 'Edit offline class',
        'sub' => $isNew ? 'Students of the course see it and book a seat.' : \App\Support\OfflineClasses::dateText($class) . ' · ' . $taken . ' of ' . $class->seats . ' seats booked'])
        <a href="{{ $isNew ? route('admin.offline-classes.index') : route('admin.offline-classes.show', $class->id) }}" class="btn btn-secondary btn-sm">Back</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif
    @if(!$courses)
        <div class="alert alert-warning">No course has offline classes yet. Choose the courses on the <a href="{{ route('admin.offline-classes.index') }}">Offline classes</a> page first.</div>
    @endif

    <form method="post" action="{{ $isNew ? route('admin.offline-classes.store') : route('admin.offline-classes.update', $class->id) }}" class="ad-form" novalidate>
        @csrf
        <div class="ad-grid-main">
            <section class="ad-card">
                <div class="ad-card__head"><h2 class="ad-card__title">Class</h2></div>
                <div class="ad-card__body">
                    <div class="form-group">
                        <label for="oc-course">Course</label>
                        <select id="oc-course" name="batch_id" class="form-control{{ $err('batch_id') }}" @if($taken) disabled @endif>
                            @foreach($courses as $id => $plan)
                                <option value="{{ $id }}" @if((string) old('batch_id', $class->batch_id) === (string) $id) selected @endif>{{ $plan }}</option>
                            @endforeach
                        </select>
                        @if($taken)<input type="hidden" name="batch_id" value="{{ $class->batch_id }}"><small class="form-text text-muted">Students have booked: the course can’t change.</small>@endif
                        {!! $msg('batch_id') !!}
                    </div>
                    <div class="form-group">
                        <label for="oc-title">Topic <span class="text-muted">(optional)</span></label>
                        <input id="oc-title" name="title" maxlength="150" class="form-control{{ $err('title') }}" value="{{ old('title', $class->title) }}" placeholder="e.g. Anatomy revision, upper limb">
                        {!! $msg('title') !!}
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="oc-date">Date</label>
                            <input id="oc-date" type="date" name="class_date" required class="form-control{{ $err('class_date') }}" value="{{ old('class_date', $class->class_date) }}" @if($isNew) min="{{ date('Y-m-d') }}" @endif>
                            {!! $msg('class_date') !!}
                        </div>
                        <div class="form-group col-md-4">
                            <label for="oc-start">Starts</label>
                            <input id="oc-start" type="time" name="start_time" required class="form-control{{ $err('start_time') }}" value="{{ old('start_time', $hm($class->start_time)) }}">
                            {!! $msg('start_time') !!}
                        </div>
                        <div class="form-group col-md-4">
                            <label for="oc-end">Ends <span class="text-muted">(optional)</span></label>
                            <input id="oc-end" type="time" name="end_time" class="form-control{{ $err('end_time') }}" value="{{ old('end_time', $hm($class->end_time)) }}">
                            {!! $msg('end_time') !!}
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="oc-venue">Venue</label>
                        <input id="oc-venue" name="venue" maxlength="150" required class="form-control{{ $err('venue') }}" value="{{ old('venue', $class->venue) }}" placeholder="e.g. PURE BASIC Dhanmondi campus">
                        {!! $msg('venue') !!}
                    </div>
                    <div class="form-group">
                        <label for="oc-address">Address</label>
                        <textarea id="oc-address" name="address" rows="3" maxlength="500" required class="form-control{{ $err('address') }}" placeholder="House, road, area, floor and room">{{ old('address', $class->address) }}</textarea>
                        {!! $msg('address') !!}
                    </div>
                    <div class="form-group">
                        <label for="oc-map">Map link <span class="text-muted">(optional)</span></label>
                        <input id="oc-map" name="map_link" type="url" maxlength="500" class="form-control{{ $err('map_link') }}" value="{{ old('map_link', $class->map_link) }}" placeholder="https://maps.app.goo.gl/…">
                        {!! $msg('map_link') !!}
                    </div>
                    <div class="form-group mb-0">
                        <label for="oc-note">Note for students <span class="text-muted">(optional)</span></label>
                        <textarea id="oc-note" name="note" rows="3" maxlength="2000" class="form-control{{ $err('note') }}" placeholder="e.g. Bring your lecture sheet and the booking pass.">{{ old('note', $class->note) }}</textarea>
                        <small class="form-text text-muted">Shown on the booking page and the pass.</small>
                        {!! $msg('note') !!}
                    </div>
                </div>
            </section>
            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        <div class="form-group">
                            <label for="oc-seats">Seats</label>
                            <input id="oc-seats" type="number" name="seats" min="{{ max(1, $taken) }}" max="1000" required style="max-width:140px" class="form-control{{ $err('seats') }}" value="{{ old('seats', $class->seats) }}">
                            <small class="form-text text-muted">Booking stops when they are all taken.@if($taken) {{ $taken }} booked.@endif</small>
                            {!! $msg('seats') !!}
                        </div>
                        <div class="custom-control custom-checkbox mb-3">
                            <input type="checkbox" class="custom-control-input" id="oc-open" name="is_open" value="1" @if($errors->any() ? old('is_open') : (int) $class->is_open) checked @endif>
                            <label class="custom-control-label font-weight-normal" for="oc-open">Booking open</label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block" @unless($courses) disabled @endunless>{{ $isNew ? 'Add class' : 'Save' }}</button>
                    </div>
                </section>
            </aside>
        </div>
    </form>
@endsection
