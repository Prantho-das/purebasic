@extends('layouts.register')
@section('content')
{{-- Verification code after login or registration (/student/otp/{id}/{login|reg}). Styles: site-pages.css + auth.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=5">
<link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}?v=1">

@php $isReg = $is_login === 'reg'; @endphp

@include('website.partials.page_banner', ['title' => 'Verify your phone'])

<section class="sp-section sp-soft au-section">
    <div class="container ed-container-expand">
        <div class="au-card au-card--narrow">
            @include('website.partials.auth_aside', [
                'eyebrow' => $isReg ? 'Almost done' : 'Secure login',
                'heading' => $isReg ? 'One last step to finish your account' : 'Keeping your account safe',
                'text'    => 'The code makes sure only you can open your account, even if someone else knows your password.',
                'points'  => [
                    'The code is 4 digits long',
                    'It arrives by SMS within a minute',
                    'Never share the code with anyone',
                ],
            ])

            <div class="au-main">
                <h2 class="au-title">Enter the verification code</h2>
                <p class="au-text">We sent a code to <strong>{{ $student->mobile }}</strong>. Type it below to continue.</p>

                @if (session('success'))
                    <div class="sp-alert sp-alert--ok" role="status"><span>{{ session('success') }}</span></div>
                @endif
                @if (session('error'))
                    <div class="sp-alert sp-alert--error" role="alert"><span>That code is not correct. Please check the SMS and try again.</span></div>
                @endif

                <form id="otp-form" class="au-form" method="post" action="{{ url('student/otp/verify/' . $student->id . '/' . $is_login) }}" data-au-form>
                    @csrf
                    <div class="sp-field au-code">
                        <label for="otp">Verification code</label>
                        <input type="text" id="otp" name="otp" inputmode="numeric" autocomplete="one-time-code"
                               pattern="[0-9]{4,6}" maxlength="6" required autofocus
                               @if ($errors->has('otp')) aria-invalid="true" aria-describedby="err-otp" @endif>
                        @if ($errors->has('otp'))<p class="sp-field__error" id="err-otp">{{ $errors->first('otp') }}</p>@endif
                    </div>
                    <div class="au-row">
                        <button type="submit" class="common-btn-design sp-btn sp-btn--submit au-submit" id="otp-submit-btn">
                            Verify and continue
                            <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                        </button>
                    </div>
                    <div class="au-row">
                        <p class="au-timer" id="otp-wait" aria-live="polite">Didn’t get it? You can ask for a new code in <strong id="timer">2:00</strong></p>
                        <p class="au-timer" id="otp-resend" hidden>
                            Didn’t get the code?
                            @if ($isReg)
                                Message us on WhatsApp and we’ll help you.
                            @else
                                <a class="au-link" href="{{ route('student.login') }}">Log in again to get a new one</a>
                            @endif
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

@include('website.partials.auth_script')
<script>
(function () {
    var input = document.getElementById('otp');
    input.addEventListener('input', function () { input.value = input.value.replace(/\D/g, '').slice(0, 6); });

    var left = 120, timer = document.getElementById('timer');
    var tick = setInterval(function () {
        left--;
        timer.textContent = Math.floor(left / 60) + ':' + ('0' + (left % 60)).slice(-2);
        if (left <= 0) {
            clearInterval(tick);
            document.getElementById('otp-wait').hidden = true;
            document.getElementById('otp-resend').hidden = false;
        }
    }, 1000);
})();
</script>
@endsection
