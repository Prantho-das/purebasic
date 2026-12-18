{{-- Homepage footer (new design). Links come from Website → Menus (footer menu); social links from Settings. --}}
@php
    $siteName = get_business_setting('site_name') ?: 'Pure Basic';
    $footerMenu = \App\Menu::ofType('footer')->root()->active()->orderBy('sort_order')->with('visibleChildren')->get();
    $footerLinks = [];
    foreach ($footerMenu as $m) {
        if ($m->url && $m->url !== '#') $footerLinks[] = $m;
        foreach ($m->visibleChildren as $c) $footerLinks[] = $c;
    }
    $socialRow = \DB::table('business_settings')->where('type', 'social_media_links')->value('value');
    $social = [];
    foreach ((array) json_decode((string) $socialRow, true) as $s) {
        if (!empty($s['link_type']) && !empty($s['link']) && $s['link'] !== '#') $social[$s['link_type']] = $s['link'];
    }
    $socialIcons = ['facebook' => 'fa-facebook-f', 'twitter' => 'fa-twitter', 'instagram' => 'fa-instagram', 'youtube' => 'fa-youtube'];

@endphp
<footer class="pbh-footer">
    <div class="pbh-wrap pbh-footer-row">
        <div><strong>{{ $siteName }}</strong> · © {{ date('Y') }}@if (get_business_setting('site_address')) · {{ \Illuminate\Support\Str::limit(get_business_setting('site_address'), 60) }}@endif</div>
        <div class="pbh-footer-links">
            @foreach ($footerLinks as $link)
                <a href="{{ $link->url ?: '#' }}">{{ $link->name }}</a>
            @endforeach
            @foreach ($social as $type => $url)
                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ucfirst($type) }}"><i class="fa-brands {{ $socialIcons[$type] ?? 'fa-' . $type }}"></i></a>
            @endforeach
        </div>
    </div>
    <div class="pbh-wrap pbh-credit">Developed by: <a href="https://mahbubur.com/" target="_blank" rel="noopener">Mahbubur Rahman</a></div>
</footer>
