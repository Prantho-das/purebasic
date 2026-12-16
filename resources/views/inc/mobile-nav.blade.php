{{--
    Floating bottom bar on phones. Items: Admin → Website content → Mobile bar (App\Support\MobileNav).
    A page hides it with @section('hide_mobile_nav', '1') (exam pages, so a tap cannot leave an exam).
--}}
@php
    $mnav = $__env->hasSection('hide_mobile_nav') ? [] : \App\Support\MobileNav::forRequest(request(), session('id'));
@endphp
@if (count($mnav))
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-nav.css') }}?v={{ @filemtime(public_path('assets/css/mobile-nav.css')) }}">
    <div class="pbmn-spacer" aria-hidden="true"></div>
    <nav class="pbmn" aria-label="Quick links">
        <ul class="pbmn__list">
            @foreach ($mnav as $l)
                <li>
                    <a href="{{ $l['href'] }}" class="pbmn__item{{ $l['current'] ? ' is-current' : '' }}" @if ($l['current']) aria-current="page" @endif
                       @if ($l['external']) target="_blank" rel="noopener" @endif>
                        <span class="pbmn__icon"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $l['icon'] !!}</svg></span>
                        <span class="pbmn__label">{{ $l['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
