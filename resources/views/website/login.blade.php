@extends('layouts.register')
@section('content')
{{-- Student login and registration (/student/login, /student/register). Styles: site-pages.css + auth.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">
<link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}?v=1">

@php
    $showRegister = request()->filled('registration') || !empty($startRegister);
    // Validation errors belong to whichever form was sent
    $loginErr = $showRegister ? null : $errors;
    $regErr = $showRegister ? $errors : null;
    $e = function ($bag, $field) { return $bag && $bag->has($field) ? $bag->first($field) : null; };
@endphp

@include('website.partials.page_banner', ['title' => $showRegister ? 'Create an account' : 'Student login'])

<section class="sp-section sp-soft au-section">
    <div class="container ed-container-expand">
        <div class="au-card">
            @include('website.partials.auth_aside', [
                'eyebrow' => 'Student portal',
                'heading' => 'Learn with Bangladesh’s dental post-graduation mentors',
                'text'    => 'One account for your courses, live classes, exams and results.',
                'points'  => [
                    'Join live classes and watch recorded lectures',
                    'Sit exams and see your results and merit position',
                    'Keep track of your enrolled batches and payments',
                ],
            ])

            <div class="au-main">
                <div class="au-tabs" role="tablist" aria-label="Log in or create an account">
                    <button type="button" class="au-tab" role="tab" id="tab-login" aria-controls="panel-login"
                            aria-selected="{{ $showRegister ? 'false' : 'true' }}" tabindex="{{ $showRegister ? '-1' : '0' }}">Log in</button>
                    <button type="button" class="au-tab" role="tab" id="tab-register" aria-controls="panel-register"
                            aria-selected="{{ $showRegister ? 'true' : 'false' }}" tabindex="{{ $showRegister ? '0' : '-1' }}">Create account</button>
                </div>

                @if (session('success'))
                    <div class="sp-alert sp-alert--ok" role="status"><span>{{ session('success') }}</span></div>
                @endif
                @if (session('error'))
                    <div class="sp-alert sp-alert--error" role="alert"><span>{{ session('error') }}</span></div>
                @endif

                {{-- Log in --}}
                <div role="tabpanel" id="panel-login" aria-labelledby="tab-login" @if ($showRegister) hidden @endif>
                    <h2 class="au-title">Welcome back</h2>
                    <p class="au-text">Log in with your mobile number and password. We’ll send a verification code to your phone.</p>

                    <form id="login-form" class="au-form" action="{{ route('student.login.submit') }}" method="post" data-au-form>
                        @csrf
                        <div class="sp-field">
                            <label for="login-mobile">Mobile number or email</label>
                            <input type="text" id="login-mobile" name="email" value="{{ $showRegister ? '' : old('email') }}"
                                   autocomplete="username" inputmode="email" placeholder="01XXXXXXXXX" required
                                   @if ($e($loginErr, 'email')) aria-invalid="true" aria-describedby="err-login-mobile" @endif>
                            @if ($e($loginErr, 'email'))<p class="sp-field__error" id="err-login-mobile">{{ $e($loginErr, 'email') }}</p>@endif
                        </div>
                        @include('website.partials.auth_password', [
                            'name' => 'password', 'id' => 'login-password', 'label' => 'Password',
                            'autocomplete' => 'current-password', 'error' => $e($loginErr, 'password'),
                        ])
                        <div class="au-row">
                            <a class="au-link" href="{{ route('reset_password') }}">Forgot your password?</a>
                        </div>
                        <div class="au-row">
                            <button type="submit" class="common-btn-design sp-btn sp-btn--submit au-submit" id="login-btn">
                                Log in
                                <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                            </button>
                        </div>
                    </form>
                    <p class="au-switch">New to Pure Basic? <button type="button" class="au-link" data-au-tab="tab-register">Create an account</button></p>
                </div>

                {{-- Registration --}}
                <div role="tabpanel" id="panel-register" aria-labelledby="tab-register" @if (!$showRegister) hidden @endif>
                    <h2 class="au-title">Create your account</h2>
                    <p class="au-text">It takes a minute. We’ll send a code to your phone to confirm it’s you.</p>

                    @if ($regErr && $regErr->any())
                        <div class="sp-alert sp-alert--error" role="alert"><span>Please check the highlighted fields below.</span></div>
                    @endif

                    <form id="registration" class="au-form" action="{{ url('/student/register/submit') }}" method="post" data-au-form>
                        @csrf
                        <div class="sp-field">
                            <label for="reg-name">Full name</label>
                            <input type="text" id="reg-name" name="name" value="{{ $showRegister ? old('name') : '' }}" autocomplete="name"
                                   placeholder="Name as on your NID" required
                                   @if ($e($regErr, 'name')) aria-invalid="true" aria-describedby="err-reg-name" @endif>
                            @if ($e($regErr, 'name'))<p class="sp-field__error" id="err-reg-name">{{ $e($regErr, 'name') }}</p>@endif
                        </div>
                        <div class="sp-field au-half">
                            <label for="reg-mobile">Mobile number</label>
                            <input type="tel" id="reg-mobile" name="mobile" value="{{ $showRegister ? old('mobile') : '' }}" autocomplete="tel"
                                   inputmode="tel" minlength="9" maxlength="15" placeholder="01XXXXXXXXX" required
                                   @if ($e($regErr, 'mobile')) aria-invalid="true" aria-describedby="err-reg-mobile" @endif>
                            @if ($e($regErr, 'mobile'))<p class="sp-field__error" id="err-reg-mobile">{{ $e($regErr, 'mobile') }}</p>@endif
                        </div>
                        <div class="sp-field au-half">
                            <label for="reg-country">Country</label>
                            <select id="reg-country" name="country">
                                <option value="Bangladesh" @if (old('country') !== 'Other') selected @endif>Bangladesh</option>
                                <option value="Other" @if (old('country') === 'Other') selected @endif>Other country</option>
                            </select>
                            @if ($e($regErr, 'country'))<p class="sp-field__error">{{ $e($regErr, 'country') }}</p>@endif
                        </div>
                        <div class="sp-field">
                            <label for="reg-email">Email</label>
                            <input type="email" id="reg-email" name="email" value="{{ $showRegister ? old('email') : '' }}" autocomplete="email"
                                   placeholder="you@example.com" required
                                   @if ($e($regErr, 'email')) aria-invalid="true" aria-describedby="err-reg-email" @endif>
                            @if ($e($regErr, 'email'))<p class="sp-field__error" id="err-reg-email">{{ $e($regErr, 'email') }}</p>@endif
                        </div>
                        @include('website.partials.auth_password', [
                            'name' => 'password', 'id' => 'reg-password', 'label' => 'Password', 'class' => 'au-half',
                            'autocomplete' => 'new-password', 'minlength' => 6, 'error' => $e($regErr, 'password'),
                        ])
                        @include('website.partials.auth_password', [
                            'name' => 'password_confirmation', 'id' => 'reg-password2', 'label' => 'Confirm password', 'class' => 'au-half',
                            'autocomplete' => 'new-password', 'minlength' => 6,
                        ])
                        <p class="sp-field__hint au-row" style="margin-top:-8px">At least 6 characters.</p>
                        <div class="au-row">
                            <button type="submit" class="common-btn-design sp-btn sp-btn--submit au-submit" id="register-btn">
                                Create account
                                <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                            </button>
                        </div>
                    </form>
                    <p class="au-switch">Already have an account? <button type="button" class="au-link" data-au-tab="tab-login">Log in</button></p>
                </div>
            </div>
        </div>
    </div>
</section>

@include('website.partials.auth_script')
<script>
(function () {
    var tabs = [document.getElementById('tab-login'), document.getElementById('tab-register')];
    function show(tab, focus) {
        tabs.forEach(function (t) {
            var on = t === tab;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.tabIndex = on ? 0 : -1;
            document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
        });
        if (focus) tab.focus();
    }
    tabs.forEach(function (t, i) {
        t.addEventListener('click', function () { show(t); });
        t.addEventListener('keydown', function (ev) {
            if (ev.key === 'ArrowRight' || ev.key === 'ArrowLeft') { ev.preventDefault(); show(tabs[1 - i], true); }
        });
    });
    document.querySelectorAll('[data-au-tab]').forEach(function (b) {
        b.addEventListener('click', function () { show(document.getElementById(b.getAttribute('data-au-tab')), true); });
    });
    if (location.hash === '#register') show(tabs[1]);
})();
</script>
@endsection
