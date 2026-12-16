<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="x-ua-compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ get_business_setting('site_name') ?: 'Pure Basic' }}</title>
    @if (get_business_setting('site_description'))
        <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags(get_business_setting('site_description')), 160) }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    {{-- Old site styles: still needed by the older section types (sliders, books, notices...) --}}
    <link rel="stylesheet" href="{{ asset('assets/css') }}/fontawesome/fontawesome-pro.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css') }}/bootstrap.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css') }}/magnific-popup.css">
    <link rel="stylesheet" href="{{ asset('assets/css') }}/swiper-bundle.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/scss/') }}/style.css?v={{ @filemtime(public_path('assets/css/scss/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/scss/') }}/responsive.css">
    <link rel="stylesheet" href="{{ asset('assets/css/home.css') }}?v={{ @filemtime(public_path('assets/css/home.css')) }}">
    @include('inc.img-fallback')
</head>

<body class="pbh">
    <a class="pbh-skip" href="#pbh-main">Skip to content</a>
    @include('website.home.header')

    <main id="pbh-main">
        @yield('content')
    </main>

    @include('website.home.footer')

    <script src="{{ asset('assets/js/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('assets/js/magnific-popup.min.js') }}"></script>
    <script src="{{ asset('assets/js/swiper-bundle.js') }}"></script>
    <script src="{{ asset('assets/js/main.js') }}?v={{ @filemtime(public_path('assets/js/main.js')) }}"></script>
    <script src="{{ asset('assets/js/home.js') }}?v={{ @filemtime(public_path('assets/js/home.js')) }}"></script>

    @yield('js')
@include('inc.mobile-nav')
</body>

</html>
