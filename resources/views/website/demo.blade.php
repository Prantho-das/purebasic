@extends('layouts.register')
@section('content')
{{-- Free demo registration (/demo/register). Styles: site-pages.css + auth.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=5">
<link rel="stylesheet" href="{{ asset('assets/css/auth.css') }}?v=1">

@php
    $e = function ($field) use ($errors) { return $errors->has($field) ? $errors->first($field) : null; };
    $attrs = function ($field, $id) use ($errors) {
        return $errors->has($field) ? 'aria-invalid="true" aria-describedby="err-' . $id . '"' : '';
    };
@endphp

@include('website.partials.page_banner', ['title' => 'Free demo class'])

<section class="sp-section sp-soft au-section">
    <div class="container ed-container-expand">
        <div class="au-card">
            @include('website.partials.auth_aside', [
                'eyebrow' => 'Try it free',
                'heading' => 'See how we teach before you enrol',
                'text'    => 'Register for the demo and get instant access to sample classes and exams.',
                'points'  => [
                    'Watch real lectures from our mentors',
                    'Try the online exam system',
                    'No payment needed',
                ],
            ])

            <div class="au-main">
                <h2 class="au-title">Register for the free demo</h2>
                <p class="au-text">Already have an account? <a class="au-link" href="{{ route('student.login') }}">Log in</a></p>

                @if ($errors->any())
                    <div class="sp-alert sp-alert--error" role="alert"><span>Please check the highlighted fields below.</span></div>
                @endif

                <form id="registration" class="au-form" action="{{ url('/demo/student/submit') }}" method="post" data-au-form>
                    @csrf
                    <input type="hidden" name="group" value="6">
                    <div class="sp-field">
                        <label for="demo-name">Full name</label>
                        <input type="text" id="demo-name" name="name" value="{{ old('name') }}" autocomplete="name" required {!! $attrs('name', 'demo-name') !!}>
                        @if ($e('name'))<p class="sp-field__error" id="err-demo-name">{{ $e('name') }}</p>@endif
                    </div>
                    <div class="sp-field au-half">
                        <label for="demo-mobile">Mobile number</label>
                        <input type="tel" id="demo-mobile" name="mobile" value="{{ old('mobile') }}" autocomplete="tel" inputmode="tel"
                               minlength="11" maxlength="11" placeholder="01XXXXXXXXX" required {!! $attrs('mobile', 'demo-mobile') !!}>
                        @if ($e('mobile'))<p class="sp-field__error" id="err-demo-mobile">{{ $e('mobile') }}</p>@endif
                    </div>
                    <div class="sp-field au-half">
                        <label for="demo-email">Email</label>
                        <input type="email" id="demo-email" name="email" value="{{ old('email') }}" autocomplete="email"
                               placeholder="you@example.com" required {!! $attrs('email', 'demo-email') !!}>
                        @if ($e('email'))<p class="sp-field__error" id="err-demo-email">{{ $e('email') }}</p>@endif
                    </div>
                    <div class="sp-field">
                        <label for="demo-medical">Medical or dental college</label>
                        <input type="text" id="demo-medical" name="medical" value="{{ old('medical') }}" required {!! $attrs('medical', 'demo-medical') !!}>
                        @if ($e('medical'))<p class="sp-field__error" id="err-demo-medical">{{ $e('medical') }}</p>@endif
                    </div>
                    @include('website.partials.auth_password', [
                        'name' => 'password', 'id' => 'demo-password', 'label' => 'Password', 'class' => 'au-half',
                        'autocomplete' => 'new-password', 'minlength' => 6, 'error' => $e('password'),
                    ])
                    @include('website.partials.auth_password', [
                        'name' => 'password_confirmation', 'id' => 'demo-password2', 'label' => 'Confirm password', 'class' => 'au-half',
                        'autocomplete' => 'new-password', 'minlength' => 6,
                    ])
                    <div class="au-row">
                        <button type="submit" class="common-btn-design sp-btn sp-btn--submit au-submit">
                            Start the free demo
                            <span class="icon"><i class="fa-classic fa-regular fa-arrow-right"></i></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

@include('website.partials.auth_script')
@endsection
