@extends('layouts.register')
@section('content')
{{-- Contact. Text, numbers and map: Admin → CMS → Pages → Contact. Messages: Admin → CMS → Messages. Styles: site-pages.css --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">

@php
    $intro = $page['intro']; $d = $page['details']; $form = $page['form']; $map = $page['map'];
    $address = array_filter((array) $d['address']);
    $numbers = collect((array) $d['whatsapp'])->filter()->map(function ($n) {
        $digits = preg_replace('/\D+/', '', $n);
        if (strpos($digits, '0') === 0) $digits = '88' . $digits; // local 01… number
        return (object) ['label' => trim($n), 'wa' => 'https://wa.me/' . $digits, 'tel' => '+' . $digits];
    });
    $email = trim((string) $d['email']);
    $hours = trim((string) $d['hours']);
    // Only real Google Maps embeds are shown
    $mapUrl = trim((string) $map['embed']);
    if (preg_match("/src=[\"']([^\"']+)[\"']/i", $mapUrl, $m)) $mapUrl = html_entity_decode($m[1]); // whole <iframe> pasted
    $mapOk = $map['_visible'] && preg_match('#^https://(www\.)?google\.[a-z.]+/maps/embed\?#i', $mapUrl);
    $showForm = $form['_visible'];

    $icon = [
        'pin'   => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'chat'  => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/><path d="M8 12h.01"/><path d="M12 12h.01"/><path d="M16 12h.01"/>',
        'mail'  => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'send'  => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
        'check' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
    ];
    $svg = function ($name) use ($icon) {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $icon[$name] . '</svg>';
    };
    $err = function ($field) use ($errors) {
        return $errors->has($field) ? '<p class="sp-field__error" id="err-' . $field . '">' . e($errors->first($field)) . '</p>' : '';
    };
@endphp

@include('website.partials.page_banner', ['title' => $page['banner']['title'] ?: 'Contact us'])

<section class="sp-section">
    <div class="container ed-container-expand">
        @include('website.partials.page_heading', $intro)

        {{-- Contact cards --}}
        <div class="sp-contact-cards">
            @if (count($address))
                <div class="sp-ccard">
                    <span class="sp-ccard__icon">{!! $svg('pin') !!}</span>
                    <h3>Visit us</h3>
                    <address>
                        @if ($d['office'])<strong>{{ $d['office'] }}</strong><br>@endif
                        @foreach ($address as $line){{ $line }}@if (!$loop->last)<br>@endif @endforeach
                    </address>
                </div>
            @endif
            @if ($numbers->isNotEmpty())
                <div class="sp-ccard">
                    <span class="sp-ccard__icon is-wa">{!! $svg('chat') !!}</span>
                    <h3>WhatsApp</h3>
                    <p class="sp-ccard__note">Quickest way to reach us</p>
                    <ul>
                        @foreach ($numbers as $n)
                            <li><a href="{{ $n->wa }}" target="_blank" rel="noopener">{{ $n->label }}<span class="sr-only"> on WhatsApp (opens in a new tab)</span></a></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if ($email)
                <div class="sp-ccard">
                    <span class="sp-ccard__icon">{!! $svg('mail') !!}</span>
                    <h3>Email</h3>
                    <ul><li><a href="mailto:{{ $email }}">{{ $email }}</a></li></ul>
                </div>
            @endif
            @if ($hours)
                <div class="sp-ccard">
                    <span class="sp-ccard__icon">{!! $svg('clock') !!}</span>
                    <h3>Office hours</h3>
                    <p>{{ $hours }}</p>
                </div>
            @endif
        </div>

        {{-- Form + map --}}
        @if ($showForm || $mapOk)
            <div class="sp-contact-main {{ $showForm && $mapOk ? 'has-both' : '' }}">
                @if ($showForm)
                    <div class="sp-form-card" id="contact-form">
                        <h2 class="sp-h3">{{ $form['heading'] }}</h2>
                        @if ($form['text'])<p class="sp-form-card__text">{{ $form['text'] }}</p>@endif

                        @if (session('contact_sent'))
                            <div class="sp-alert sp-alert--ok" role="status">{!! $svg('check') !!}<span>{{ session('contact_sent') }}</span></div>
                        @endif
                        @if ($errors->any())
                            <div class="sp-alert sp-alert--error" role="alert"><span>Please check the highlighted fields below.</span></div>
                        @endif

                        <form method="POST" action="{{ route('contact.send') }}#contact-form" class="sp-form" novalidate>
                            @csrf
                            {{-- spam trap: hidden from people --}}
                            <div class="sp-hp" aria-hidden="true">
                                <label for="cf-website">Website</label>
                                <input type="text" id="cf-website" name="website" tabindex="-1" autocomplete="off">
                            </div>

                            <div class="sp-field sp-field--full">
                                <label for="cf-name">Your name <span aria-hidden="true">*</span></label>
                                <input type="text" id="cf-name" name="name" value="{{ old('name') }}" maxlength="80" autocomplete="name" required
                                       @if ($errors->has('name')) aria-invalid="true" aria-describedby="err-name" @endif>
                                {!! $err('name') !!}
                            </div>
                            <div class="sp-field">
                                <label for="cf-phone">Phone / WhatsApp</label>
                                <input type="tel" id="cf-phone" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" inputmode="tel" placeholder="01XXXXXXXXX"
                                       @if ($errors->has('phone')) aria-invalid="true" aria-describedby="err-phone" @endif>
                                {!! $err('phone') !!}
                            </div>
                            <div class="sp-field">
                                <label for="cf-email">Email</label>
                                <input type="email" id="cf-email" name="email" value="{{ old('email') }}" maxlength="120" autocomplete="email"
                                       @if ($errors->has('email')) aria-invalid="true" aria-describedby="err-email" @endif>
                                {!! $err('email') !!}
                            </div>
                            <p class="sp-form__hint sp-field--full">Give us a phone number or an email (or both) so we can reply.</p>
                            <div class="sp-field sp-field--full">
                                <label for="cf-subject">Subject</label>
                                <input type="text" id="cf-subject" name="subject" value="{{ old('subject') }}" maxlength="120" placeholder="e.g. Question about the 66th batch"
                                       @if ($errors->has('subject')) aria-invalid="true" aria-describedby="err-subject" @endif>
                                {!! $err('subject') !!}
                            </div>
                            <div class="sp-field sp-field--full">
                                <label for="cf-message">Message <span aria-hidden="true">*</span></label>
                                <textarea id="cf-message" name="message" rows="5" maxlength="2000" required
                                          @if ($errors->has('message')) aria-invalid="true" aria-describedby="err-message" @endif>{{ old('message') }}</textarea>
                                {!! $err('message') !!}
                            </div>
                            <div class="sp-field--full">
                                <button type="submit" class="common-btn-design sp-btn sp-btn--submit"><span class="sp-btn__label">{{ $form['button_text'] ?: 'Send message' }}</span>
                                    <span class="icon"><i class="fa-classic fa-regular fa-paper-plane"></i></span>
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

                @if ($mapOk)
                    <div class="sp-map">
                        @if ($map['heading'])<h2 class="sp-h3">{{ $map['heading'] }}</h2>@endif
                        <div class="sp-map__frame">
                            <iframe src="{{ $mapUrl }}" title="Map: {{ $d['office'] ?: 'our office' }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
</section>

<script>
(function () {
    // Stop a double submit while the message is sending
    var f = document.querySelector('.sp-form');
    if (!f) return;
    f.addEventListener('submit', function () {
        var b = f.querySelector('.sp-btn--submit');
        setTimeout(function () { b.disabled = true; b.querySelector('.sp-btn__label').textContent = 'Sending…'; }, 0);
    });
})();
</script>
@endsection
