@extends('layouts.register')

{{--
    "Your details" step between Enroll and payment (StudentController@updateInfo).
    Asks only for what the account is missing, plus WhatsApp; a courier address when the batch sends notes.
--}}

@section('content')
    <link rel="stylesheet" href="{{ asset('assets/css/student-profile.css') }}">
    @php
        $isBatch = $type === 'batch';
        $fee = null;
        if ($isBatch && $enrolment && (float) $enrolment->payable > 0) {
            $fee = '৳' . number_format((float) $enrolment->payable);
        } elseif ($isBatch && $batch && trim((string) $batch->ammount) !== '') {
            $fee = $batch->ammount;
        }
        $asks = array_filter([
            empty($student->name) ? 'name' : null,
            empty($student->mobile) ? 'phone' : null,
            empty($student->email) ? 'email' : null,
            empty($student->password) ? 'password' : null,
        ]);
        $err = function ($field) use ($errors) {
            return $errors->has($field) ? '<div class="ui-error" role="alert">' . e($errors->first($field)) . '</div>' : '';
        };
        $bad = function ($field) use ($errors) { return $errors->has($field) ? ' is-invalid' : ''; };
    @endphp

    <div class="student-profile-page ui-page">
        <div class="profile-body">
            <div class="container">
                <div class="ui-wrap">
                    <a class="ui-back" href="{{ $isBatch ? url('/batch_details/' . $id) : url('/student/profile/' . $userId) }}"><i class="fa-regular fa-arrow-left"></i> Back</a>

                    @if ($isBatch)
                        <ol class="ui-steps" aria-label="Enrolment steps">
                            <li class="is-done"><span>1</span> Enroll</li>
                            <li class="is-current" aria-current="step"><span>2</span> Your details</li>
                            <li><span>3</span> Payment</li>
                        </ol>
                    @endif

                    <div class="profile-card ui-card">
                        <div class="ui-course">
                            <div class="ui-course-icon"><i class="fa-regular {{ $isBatch ? 'fa-graduation-cap' : 'fa-stethoscope' }}"></i></div>
                            <div class="ui-course-text">
                                <span>{{ $isBatch ? 'You are enrolling in' : 'Clinical case' }}</span>
                                <strong>{{ $title }}</strong>
                            </div>
                            @if ($fee)
                                <div class="ui-fee"><span>Fee</span><strong>{{ $fee }}</strong></div>
                            @endif
                        </div>

                        @if (session('success'))
                            <div class="ui-note ui-note-ok"><i class="fa-regular fa-circle-check"></i> {{ session('success') }}</div>
                        @elseif (session('error'))
                            <div class="ui-note ui-note-warn"><i class="fa-regular fa-circle-info"></i> {{ session('error') }}</div>
                        @endif

                        <form action="{{ url('updateInfo/' . $userId . '/' . $type . '/' . $id) }}" method="post" class="profile-form ui-form" novalidate>
                            @csrf
                            <h1 class="ui-title">Your contact details</h1>
                            <p class="ui-sub">We use these to confirm your payment and send class links and updates.</p>

                            @if (in_array('name', $asks))
                                <div class="form-group">
                                    <label class="form-label" for="ui-name">Full name</label>
                                    <input id="ui-name" type="text" name="name" class="form-control{{ $bad('name') }}" value="{{ old('name') }}" maxlength="255" autocomplete="name" required>
                                    <small class="ui-hint">As on your NID, BMDC registration or certificate.</small>
                                    {!! $err('name') !!}
                                </div>
                            @endif

                            @if (in_array('phone', $asks))
                                <div class="form-group">
                                    <label class="form-label" for="ui-phone">Phone number</label>
                                    <input id="ui-phone" type="tel" name="phone_number" class="form-control{{ $bad('phone_number') }}" value="{{ old('phone_number') }}" inputmode="tel" autocomplete="tel" placeholder="01712345678" required>
                                    {!! $err('phone_number') !!}
                                </div>
                            @endif

                            @if (in_array('email', $asks))
                                <div class="form-group">
                                    <label class="form-label" for="ui-email">E-mail address</label>
                                    <input id="ui-email" type="email" name="email" class="form-control{{ $bad('email') }}" value="{{ old('email') }}" maxlength="255" autocomplete="email" placeholder="you@example.com" required>
                                    {!! $err('email') !!}
                                </div>
                            @endif

                            <div class="form-group">
                                <label class="form-label" for="ui-wa">WhatsApp number</label>
                                <div class="ui-input-icon">
                                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                    <input id="ui-wa" type="tel" name="whatsapp_number" class="form-control{{ $bad('whatsapp_number') }}" value="{{ old('whatsapp_number', $student->whatsapp_number ?: $student->mobile) }}" inputmode="tel" autocomplete="tel" placeholder="01712345678" required>
                                </div>
                                <small class="ui-hint">Class links and batch updates are shared on WhatsApp.</small>
                                {!! $err('whatsapp_number') !!}
                            </div>

                            @if ($courier == 1)
                                <div class="form-group">
                                    <label class="form-label" for="ui-address">Courier address for lecture notes <span class="ui-optional">optional</span></label>
                                    <textarea id="ui-address" name="address" rows="2" class="form-control{{ $bad('address') }}" maxlength="500" placeholder="Your nearest Sundarban Courier Service counter">{{ old('address', $student->address) }}</textarea>
                                    <small class="ui-hint">Leave empty if you do not want printed lecture notes.</small>
                                    {!! $err('address') !!}
                                </div>
                            @endif

                            @if (in_array('password', $asks))
                                <div class="ui-split">
                                    <div class="form-group">
                                        <label class="form-label" for="ui-pass">Create a password</label>
                                        <input id="ui-pass" type="password" name="password" class="form-control{{ $bad('password') }}" minlength="6" autocomplete="new-password" required>
                                        {!! $err('password') !!}
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="ui-pass2">Repeat password</label>
                                        <input id="ui-pass2" type="password" name="password_confirmation" class="form-control" minlength="6" autocomplete="new-password" required>
                                    </div>
                                </div>
                                <small class="ui-hint ui-hint-top">At least 6 characters. You will use it with your phone number to log in.</small>
                            @endif

                            <button type="submit" class="btn-save-profile ui-submit">
                                {{ $isBatch ? 'Continue to payment' : 'Continue' }} <i class="fa-regular fa-arrow-right"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('website.partials.enrol_styles')
@endsection
