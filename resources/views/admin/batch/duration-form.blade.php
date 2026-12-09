@extends('layouts.admin')
{{-- Add / edit a duration and fee of a batch (table batch_duration): what a student pays and how many days of access it buys. --}}
@php
    $editing = (bool) $duration->bd_id;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback">' . e($errors->first($f)) . '</div>' : ''; };
    $selected = (string) old('batch_id', $duration->bd_batch_id);
    $batchName = optional($batches->firstWhere('id', (int) $duration->bd_batch_id))->plan;
    $end = old('subscription_end', $duration->subscription_end ? substr($duration->subscription_end, 0, 10) : '');
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit duration and fee' : 'Add duration and fee',
        'sub' => $editing ? ($batchName ?: 'Batch #' . $duration->bd_batch_id) . ' · #' . $duration->bd_id : 'Students choose one of a batch’s durations when they pay',
    ])
        <a href="{{ route('show.duration') }}" class="btn btn-secondary btn-sm">Back to durations</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $editing ? route('update.duration') : route('store.duration') }}" class="ad-form" novalidate>
        @csrf
        @if($editing)<input type="hidden" name="bd_id" value="{{ $duration->bd_id }}">@endif
        <div class="ad-grid-main">
            <section class="ad-card" aria-labelledby="sec-d">
                <div class="ad-card__head"><h2 class="ad-card__title" id="sec-d">Duration and fee</h2></div>
                <div class="ad-card__body">
                    <div class="form-group">
                        <label for="d-batch">Batch</label>
                        @if($editing)
                            <p class="form-control-plaintext py-0" id="d-batch">{{ $batchName ?: 'Batch #' . $duration->bd_batch_id }}</p>
                            <small class="form-text text-muted">The batch can't be changed: enrolments point to this duration. Add a new one to another batch instead.</small>
                        @else
                            <select id="d-batch" name="batch_id" class="form-control{{ $err('batch_id') }}">
                                <option value="">Choose a batch</option>
                                @foreach($batches as $b)
                                    <option value="{{ $b->id }}" @if($selected === (string) $b->id) selected @endif>{{ $b->plan }}</option>
                                @endforeach
                            </select>
                            {!! $msg('batch_id') !!}
                        @endif
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="d-days">Access</label>
                            <div class="input-group">
                                <input id="d-days" name="batch_duration" type="text" inputmode="numeric" required class="form-control{{ $err('batch_duration') }}" value="{{ old('batch_duration', $duration->bd_duration) }}">
                                <div class="input-group-append"><span class="input-group-text">days</span></div>
                                {!! $msg('batch_duration') !!}
                            </div>
                        </div>
                        <div class="form-group col-md-6">
                            <label for="d-fee">Fee</label>
                            <div class="input-group">
                                <div class="input-group-prepend"><span class="input-group-text">৳</span></div>
                                <input id="d-fee" name="batch_fee" type="text" inputmode="numeric" required class="form-control{{ $err('batch_fee') }}" value="{{ old('batch_fee', $duration->bd_fee !== null ? (int) $duration->bd_fee : '') }}">
                                {!! $msg('batch_fee') !!}
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="d-info">Note for students <span class="text-muted">(optional)</span></label>
                        <input id="d-info" name="information" type="text" maxlength="500" class="form-control{{ $err('information') }}" value="{{ old('information', $duration->information) }}" placeholder="e.g. With printed lecture notes">
                        <small class="form-text text-muted">Shown beside the price on the payment page.</small>
                        {!! $msg('information') !!}
                    </div>
                    <div class="form-group mb-0">
                        <label for="d-end">Fixed end date <span class="text-muted">(optional)</span></label>
                        <input id="d-end" name="subscription_end" type="date" class="form-control{{ $err('subscription_end') }}" value="{{ $end }}" style="max-width: 220px" aria-describedby="d-end-help">
                        <small id="d-end-help" class="form-text text-muted">If set, everyone who buys this ends on this date instead of after the number of days (e.g. a batch that ends on exam day).</small>
                        {!! $msg('subscription_end') !!}
                    </div>
                </div>
            </section>
            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        @if($editing)
                            <p class="ad-cell-sub mb-1">Bought by</p>
                            <p class="mb-2 tabular">{{ number_format($buyers) }} {{ str_plural('enrolment', $buyers) }}</p>
                            <p class="ad-cell-sub mb-3">A change applies to new payments; current students keep the access and fee they already have.</p>
                        @endif
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save' : 'Add duration and fee' }}</button>
                    </div>
                </section>
            </aside>
        </div>
    </form>
@endsection
