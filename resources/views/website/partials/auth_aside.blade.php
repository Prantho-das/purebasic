{{--
    Navy brand panel for the login / registration / reset pages.
    @include('website.partials.auth_aside', ['eyebrow' => ..., 'heading' => ..., 'text' => ..., 'points' => [...]])
    The WhatsApp number comes from Admin → CMS → Pages → Contact.
--}}
@php
    $auWa = collect((array) (\App\SitePage::contentFor('contact')['details']['whatsapp'] ?? []))->filter()->first();
    $auWaDigits = $auWa ? preg_replace('/\D+/', '', $auWa) : '';
    if ($auWaDigits && strpos($auWaDigits, '0') === 0) $auWaDigits = '88' . $auWaDigits;
@endphp
<aside class="au-aside">
    <span class="au-aside__eyebrow">{{ $eyebrow ?? 'Pure Basic' }}</span>
    <h2>{{ $heading }}</h2>
    @if (!empty($text))<p>{{ $text }}</p>@endif
    @if (!empty($points))
        <ul class="au-points">
            @foreach ($points as $point)
                <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg>
                    <span>{{ $point }}</span>
                </li>
            @endforeach
        </ul>
    @endif
    <p class="au-help">
        Need help?
        @if ($auWaDigits)
            WhatsApp us at <a href="https://wa.me/{{ $auWaDigits }}" target="_blank" rel="noopener">{{ trim($auWa) }}</a>
        @else
            <a href="{{ route('contact') }}">Contact us</a>
        @endif
    </p>
</aside>
