@extends('layouts.register')
@section('content')
{{-- Forgot password, step 1 (/student/reset_password). Styles: site-pages.css + auth.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">
<link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}?v=1">

@include('website.partials.page_banner', ['title' => 'Reset password'])

<section class="sp-section sp-soft au-section">
    <div class="container ed-container-expand">
        <div class="au-card au-card--narrow">
            @include('website.partials.auth_aside', [
                'eyebrow' => 'Account help',
                'heading' => 'Forgot your password? It happens.',
                'text'    => 'Reset it in two quick steps and you’ll be back in your classes in no time.',
                'points'  => [
                    'Enter the mobile number you registered with',
                    'Type the code we send you by SMS',
                    'Choose a new password and log in',
                ],
            ])

            <div class="au-main">
                <ol class="au-steps" aria-label="Progress">
                    <li class="is-current" aria-current="step"><span>1</span> Your number</li>
                    <li><span>2</span> New password</li>
                </ol>
                <h2 class="au-title">Find your account</h2>
                <p class="au-text">Enter the mobile number or email you registered with. We’ll send you a code to reset your password.</p>

                @if (session('error'))
                    <div class="sp-alert sp-alert--error" role="alert"><span>We couldn’t find an active account with that mobile number or email. Please check it and try again.</span></div>
                @endif

                <form action="{{ url('/student/reset_otp') }}" method="post" id="searchForm" class="au-form" data-au-form>
                    @csrf
                    <div class="sp-field">
                        <label for="mobile">Mobile number or email</label>
                        <input type="text" name="email" id="mobile" value="{{ old('email') }}" autocomplete="username"
                               placeholder="01XXXXXXXXX" required autofocus
                               @if ($errors->has('email')) aria-invalid="true" aria-describedby="err-mobile" @endif>
                        @if ($errors->has('email'))<p class="sp-field__error" id="err-mobile">{{ $errors->first('email') }}</p>@endif
                    </div>
                    <div class="au-row">
                        <button type="submit" class="common-btn-design sp-btn sp-btn--submit au-submit">
                            Send code
                            <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                        </button>
                    </div>
                </form>
                <p class="au-switch">Remembered it? <a class="au-link" href="{{ route('student.login') }}">Back to login</a></p>
            </div>
        </div>
    </div>
</section>

@include('website.partials.auth_script')
<script>
// Phone numbers: keep digits only and drop a leading 88 country code (emails are left as typed)
document.getElementById('searchForm').addEventListener('submit', function () {
    var f = document.getElementById('mobile');
    if (f.value.indexOf('@') === -1) f.value = f.value.replace(/\D/g, '').replace(/^88/, '');
});
</script>
@endsection
