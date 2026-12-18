{{-- Homepage header (new design). Links come from Website → Menus (header menu); the logo from Settings. --}}
@php
    $siteName = get_business_setting('site_name') ?: 'Pure Basic';
    $logo = get_business_setting('site_logo');
    $menu = \App\Menu::ofType('header')->root()->active()->orderBy('sort_order')->with('visibleChildren')->get();
    $sessionId = Session::get('id');
    $student = $sessionId ? \App\Student::where('id', $sessionId)->first() : null;
    $hasFinder = \App\HomeSection::where('is_active', 1)->where('section_type', 'batch_finder')->exists();
    $enrollLink = $hasFinder ? '#batches' : route('web.search');
@endphp
<header class="pbh-header">
    <nav class="pbh-nav pbh-wrap" aria-label="Main">
        <a href="{{ url('/') }}" class="pbh-brand">
            @if ($logo)
                <img src="{{ asset('storage/' . $logo) }}" alt="" class="pbh-brand-logo">
            @endif
            <span>{{ $siteName }}</span>
        </a>
        <button type="button" class="pbh-menu-btn" aria-expanded="false" aria-controls="pbh-links">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path class="pbh-ico-open" d="M4 7h16M4 12h16M4 17h16"></path><path class="pbh-ico-close" d="M6 6l12 12M18 6L6 18"></path></svg>
            <span class="pbh-sr">Menu</span>
        </button>
        <div class="pbh-nav-body" id="pbh-links">
            <ul class="pbh-links">
                @foreach ($menu as $item)
                    <li class="{{ count($item->visibleChildren) ? 'has-sub' : '' }}">
                        <a href="{{ $item->url ?: '#' }}">{{ $item->name }}</a>
                        @if (count($item->visibleChildren))
                            {{-- Phones and tablets only: opens the links below --}}
                            <button type="button" class="pbh-sub-btn" aria-expanded="false" aria-label="{{ $item->name }}: more links">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"></path></svg>
                            </button>
                            <div class="pbh-sub-wrap">
                                <ul class="pbh-sub">
                                    @foreach ($item->visibleChildren as $child)
                                        <li><a href="{{ $child->url ?: '#' }}">{{ $child->name }}</a></li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="pbh-nav-actions">
                @if ($student)
                    <a href="{{ url('/student/profile/' . $student->id) }}" class="pbh-btn pbh-btn-ghost">{{ \Illuminate\Support\Str::words($student->name, 1, '') }} · My account</a>
                    <a href="{{ url('/student/logout') }}" class="pbh-btn pbh-btn-ghost">Log out</a>
                @else
                    <a href="{{ url('/student/login') }}" class="pbh-btn pbh-btn-ghost">Student login</a>
                    <a href="{{ $enrollLink }}" class="pbh-btn pbh-btn-gold">Enroll now</a>
                @endif
            </div>
        </div>
    </nav>
</header>
