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

    <style>
        .ui-page .profile-body { padding: 28px 0 48px; background: #f4f7fb; }
        .ui-wrap { max-width: 620px; margin: 0 auto; }
        .ui-back { display: inline-flex; align-items: center; gap: 8px; color: #4a5b6c; font-weight: 600; font-size: 14px; text-decoration: none; margin-bottom: 14px; }
        .ui-back:hover { color: #0196c0; }

        .ui-steps { display: flex; gap: 8px; list-style: none; margin: 0 0 16px; padding: 0; counter-reset: none; }
        .ui-steps li { flex: 1; display: flex; align-items: center; gap: 8px; padding: 10px 12px; border-radius: 12px; background: #fff; color: #8a97a5; font-size: 13px; font-weight: 600; box-shadow: 0 1px 6px rgba(0,0,0,.05); }
        .ui-steps li span { width: 24px; height: 24px; flex: 0 0 24px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; background: #eef2f6; color: #6c7a89; font-size: 12px; }
        .ui-steps li.is-done { color: #157347; }
        .ui-steps li.is-done span { background: #d1f0df; color: #157347; }
        .ui-steps li.is-current { color: #0b1f33; box-shadow: 0 0 0 2px #02b3e4; }
        .ui-steps li.is-current span { background: #02b3e4; color: #fff; }

        .ui-card { overflow: hidden; }
        .ui-course { display: flex; align-items: center; gap: 14px; padding: 18px 22px; background: linear-gradient(135deg, #e8f8fd 0%, #f2fbfe 100%); border-bottom: 1px solid #e3eef3; }
        .ui-course-icon { width: 46px; height: 46px; flex: 0 0 46px; border-radius: 12px; background: #fff; color: #0196c0; display: flex; align-items: center; justify-content: center; font-size: 20px; box-shadow: 0 2px 8px rgba(2,179,228,.15); }
        .ui-course-text { flex: 1; min-width: 0; }
        .ui-course-text span, .ui-fee span { display: block; font-size: 12px; color: #6c7a89; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; }
        .ui-course-text strong { display: block; font-size: 16px; color: #0b1f33; line-height: 1.35; }
        .ui-fee { text-align: right; }
        .ui-fee strong { font-size: 18px; color: #0b1f33; white-space: nowrap; }

        .ui-note { margin: 16px 22px 0; padding: 10px 14px; border-radius: 10px; font-size: 14px; display: flex; gap: 8px; align-items: flex-start; }
        .ui-note i { margin-top: 3px; }
        .ui-note-ok { background: #e7f6ee; color: #146c43; }
        .ui-note-warn { background: #fff6e0; color: #8a5a00; }

        .ui-form { padding: 22px; }
        .ui-title { font-size: 20px; font-weight: 700; color: #0b1f33; margin: 0 0 4px; }
        .ui-sub { color: #6c7a89; font-size: 14px; margin: 0 0 20px; }
        .ui-form .form-group { margin-bottom: 16px; }
        .ui-form .form-label { display: block; margin-bottom: 6px; }
        .ui-form .form-control { width: 100%; }
        .ui-form .form-control.is-invalid { border-color: #dc3545; }
        .ui-hint { display: block; margin-top: 5px; color: #8a97a5; font-size: 12.5px; }
        .ui-hint-top { margin: -8px 0 16px; }
        .ui-error { margin-top: 5px; color: #dc3545; font-size: 13px; font-weight: 500; }
        .ui-optional { text-transform: none; font-weight: 500; color: #9aa6b2; letter-spacing: 0; }
        .ui-input-icon { position: relative; }
        .ui-input-icon i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #25d366; font-size: 18px; pointer-events: none; }
        .ui-input-icon .form-control { padding-left: 42px; }
        .ui-split { display: grid; grid-template-columns: 1fr 1fr; gap: 0 14px; }
        .ui-submit { width: 100%; display: inline-flex; align-items: center; justify-content: center; gap: 10px; padding: 13px 20px; font-size: 15px; margin-top: 6px; }

        @media (max-width: 575.98px) {
            .ui-page .profile-body { padding: 16px 0 32px; }
            .ui-steps li { padding: 8px; font-size: 12px; gap: 6px; }
            .ui-course { padding: 16px; flex-wrap: wrap; }
            .ui-fee { text-align: left; width: 100%; padding-left: 60px; }
            .ui-form { padding: 18px 16px; }
            .ui-split { grid-template-columns: 1fr; }
        }
    </style>
@endsection
