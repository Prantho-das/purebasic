@extends('layouts.admin')
{{-- Add / edit a batch (MembershipController). Students buy a batch through its durations and fees; the website shows it through its course card. --}}
@php
    $editing = $batch->exists;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback">' . e($errors->first($f)) . '</div>' : ''; };
    $v = function ($f) use ($batch) { return old($f, $batch->getAttributes()[$f] ?? null); };
    $types = \App\Http\Controllers\MembershipController::TYPES;
    $type = (string) $v('type');
    $days = old('subscription_days', (int) $batch->subscription_days > 0 ? $batch->subscription_days : '');
    $courier = $errors->any() ? (bool) old('courier') : (bool) $batch->courier;
    $show = $errors->any() ? (bool) old('show') : (bool) $batch->show;
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit batch' : 'Add batch',
        'sub' => $editing ? $batch->plan . ' · #' . $batch->id : 'A batch groups students, lectures and exams; students buy it through its durations and fees',
    ])
        <a href="{{ url('/admin/addmition/batch') }}" class="btn btn-secondary btn-sm">Back to batches</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($editing && (int) $batch->status === 0)
        <div class="alert alert-warning" role="status">This batch is archived. Its students, payments, lectures and exams are kept; restore it from the Archived tab of Batches.</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $editing ? url('/admin/addmition/batch/update') : url('/admin/addmition/batch/add') }}" class="ad-form" novalidate>
        @csrf
        @if($editing)<input type="hidden" name="id" value="{{ $batch->id }}">@endif
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-batch">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-batch">Batch</h2></div>
                    <div class="ad-card__body">
                        <div class="form-row">
                            <div class="form-group col-md-8">
                                <label for="b-plan">Name</label>
                                <input id="b-plan" name="plan" type="text" maxlength="255" required class="form-control{{ $err('plan') }}" value="{{ $v('plan') }}" placeholder="e.g. 67th Online Post Graduation Batch">
                                {!! $msg('plan') !!}
                            </div>
                            <div class="form-group col-md-4">
                                <label for="b-type">Type</label>
                                <select id="b-type" name="type" class="form-control{{ $err('type') }}">
                                    <option value="">None</option>
                                    @foreach($types as $key => $label)
                                        <option value="{{ $key }}" @if($type === $key) selected @endif>{{ $label }}</option>
                                    @endforeach
                                    @if($type !== '' && !isset($types[$type]))
                                        <option value="{{ $type }}" selected>{{ $type }}</option>
                                    @endif
                                </select>
                                {!! $msg('type') !!}
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="b-grad">Who it's for <span class="text-muted">(optional)</span></label>
                            <input id="b-grad" name="graduation" type="text" maxlength="255" class="form-control{{ $err('graduation') }}" value="{{ $v('graduation') }}" placeholder="e.g. FCPS Part 1, MS, MD, DDS">
                            {!! $msg('graduation') !!}
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4 mb-md-0">
                                <label for="b-duration">Duration text <span class="text-muted">(optional)</span></label>
                                <input id="b-duration" name="duration" type="text" maxlength="255" class="form-control{{ $err('duration') }}" value="{{ $v('duration') }}" placeholder="e.g. 7 months">
                                {!! $msg('duration') !!}
                            </div>
                            <div class="form-group col-md-4 mb-md-0">
                                <label for="b-fee">Fee text <span class="text-muted">(optional)</span></label>
                                <input id="b-fee" name="ammount" type="text" maxlength="255" class="form-control{{ $err('ammount') }}" value="{{ $v('ammount') }}" placeholder="e.g. 12000 Taka">
                                {!! $msg('ammount') !!}
                            </div>
                            <div class="form-group col-md-4 mb-0">
                                <label for="b-days">Access days <span class="text-muted">(optional)</span></label>
                                <input id="b-days" name="subscription_days" type="text" inputmode="numeric" class="form-control{{ $err('subscription_days') }}" value="{{ $days }}" placeholder="365" aria-describedby="b-days-help">
                                {!! $msg('subscription_days') !!}
                            </div>
                        </div>
                        <small id="b-days-help" class="form-text text-muted mt-2">What students pay and how long access lasts come from the batch's <strong>durations and fees</strong>. Access days are used only when a payment is approved by hand without a duration (blank: 365).</small>
                    </div>
                </section>
            </div>

            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="courier" value="1" id="b-courier" @if($courier) checked @endif>
                            <label class="form-check-label" for="b-courier"><strong>Ask for a delivery address</strong></label>
                        </div>
                        <p class="ad-cell-sub mb-3">For batches that post printed notes: students enter a courier address with their payment details.</p>
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="show" value="1" id="b-show" @if($show) checked @endif>
                            <label class="form-check-label" for="b-show"><strong>Listed</strong></label>
                        </div>
                        <p class="ad-cell-sub mb-3">Old "show in home page" switch. The current website shows batches through their course cards instead.</p>
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save' : 'Add batch' }}</button>
                    </div>
                </section>

                @if($editing)
                    <section class="ad-card" aria-labelledby="sec-sell">
                        <div class="ad-card__head"><h2 class="ad-card__title" id="sec-sell">Selling</h2></div>
                        <div class="ad-card__body">
                            <p class="ad-cell-sub mb-1">Durations and fees</p>
                            @forelse($durations as $d)
                                <p class="mb-1 tabular"><a href="{{ url('/admin/admission/editbatchduration/' . $d->bd_id) }}">{{ $d->bd_duration }} d · ৳{{ number_format($d->bd_fee) }}</a>{{ $d->information ? ' · ' . str_limit($d->information, 30) : '' }}</p>
                            @empty
                                <p class="mb-1"><span class="ad-warn-text">None</span>: students can't buy this batch.</p>
                            @endforelse
                            <p class="mb-3"><a href="{{ url('/admin/admission/addbatchduration?batch=' . $batch->id) }}"><i class="fas fa-plus mr-1" aria-hidden="true"></i>Add duration and fee</a></p>

                            <p class="ad-cell-sub mb-1">Course card</p>
                            <p class="mb-3">
                                @if($card)
                                    <a href="{{ url('/admin/batchPackage/edit/' . $card->id) }}">{{ str_limit($card->title, 40) }}</a> · {{ $card->showing_status ? 'shown' : 'hidden' }}
                                @else
                                    None · <a href="{{ url('/admin/batchPackage/create?batch=' . $batch->id) }}">Make one</a>
                                @endif
                            </p>

                            <p class="ad-cell-sub mb-1">Active students</p>
                            <p class="mb-0 tabular"><a href="{{ url('/admin/batch_student?status=active&batch=' . $batch->id) }}">{{ number_format($active) }}</a></p>
                        </div>
                    </section>
                @endif
            </aside>
        </div>
    </form>

    @if($editing && (int) $batch->status === 1)
        <form method="post" action="{{ url('/admin/addmition/batch/delete/' . $batch->id) }}" class="ad-danger-zone"
              data-confirm="Archive “{{ $batch->plan }}”? Its students, payments, lectures and exams are kept, and you can restore it." data-confirm-label="Archive">
            @csrf
            <button type="submit" class="btn btn-link text-danger px-0">Archive this batch</button>
        </form>
    @endif
@endsection
