@extends('layouts.register')
@section('content')
{{-- Forgot password, step 2: code + new password (/student/reset_otp/{id}/reset_password). Styles: site-pages.css + auth.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">
<link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}?v=1">

@include('website.partials.page_banner', ['title' => 'Reset password'])

<section class="sp-section sp-soft au-section">
    <div class="container ed-container-expand">
        <div class="au-card au-card--narrow">
            @include('website.partials.auth_aside', [
                'eyebrow' => 'Account help',
                'heading' => 'Choose a new password',
                'text'    => 'Pick something you haven’t used before and keep it to yourself.',
                'points'  => [
                    'At least 6 characters',
                    'Mix letters and numbers to make it stronger',
                    'The code is valid for this reset only',
                ],
            ])

            <div class="au-main">
                <ol class="au-steps" aria-label="Progress">
                    <li class="is-done"><span>1</span> Your number</li>
                    <li class="is-current" aria-current="step"><span>2</span> New password</li>
                </ol>
                <h2 class="au-title">Set a new password</h2>
                <p class="au-text">We sent a code to <strong>{{ $student->mobile }}</strong>. Enter it with your new password.</p>

                @if (session('error'))
                    <div class="sp-alert sp-alert--error" role="alert"><span>That code is not correct. Please check the SMS and try again.</span></div>
                @endif

                <form action="{{ url('/student/' . $student->id . '/reset_pass_submit') }}" method="post" class="au-form" data-au-form>
                    @csrf
                    <div class="sp-field au-code">
                        <label for="otp">Verification code</label>
                        <input type="text" id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code"
                               pattern="[0-9]{4,6}" maxlength="6" required autofocus
                               @if ($errors->has('otp')) aria-invalid="true" aria-describedby="err-otp" @endif>
                        @if ($errors->has('otp'))<p class="sp-field__error" id="err-otp">{{ $errors->first('otp') }}</p>@endif
                    </div>
                    @include('website.partials.auth_password', [
                        'name' => 'password', 'id' => 'new-password', 'label' => 'New password', 'class' => 'au-half',
                        'autocomplete' => 'new-password', 'minlength' => 6, 'error' => $errors->first('password'),
                    ])
                    @include('website.partials.auth_password', [
                        'name' => 'password_confirmation', 'id' => 'new-password2', 'label' => 'Confirm password', 'class' => 'au-half',
                        'autocomplete' => 'new-password', 'minlength' => 6,
                    ])
                    <div class="au-row">
                        <button type="submit" class="common-btn-design sp-btn sp-btn--submit au-submit">
                            Save new password
                            <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                        </button>
                    </div>
                </form>
                <p class="au-switch">Didn’t get the code? <a class="au-link" href="{{ route('reset_password') }}">Start again</a></p>
            </div>
        </div>
    </div>
</section>

@include('website.partials.auth_script')
<script>
document.getElementById('otp').addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 6); });
</script>
@endsection
