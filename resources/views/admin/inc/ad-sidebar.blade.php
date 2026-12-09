{{-- Sidebar built from App\Support\AdminNav: one list for links, the active item and the top-bar title. --}}
<aside class="ad-sidebar" id="ad-sidebar" aria-label="Admin navigation">
    <a class="ad-brand" href="{{ url('/admin') }}">
        <span class="ad-brand__mark" aria-hidden="true">P</span>
        <span>Purebasic<small>Admin</small></span>
    </a>
    <nav class="ad-nav">
        @foreach($adNavGroups as $group)
            <div class="ad-nav__group">
                @if($group['label'])
                    <p class="ad-nav__label">{{ $group['label'] }}</p>
                @endif
                <ul>
                    @foreach($group['items'] as $item)
                        <li>
                            <a class="ad-nav__link" href="{{ $item['url'] }}"
                               @if($adNavCurrent && $adNavCurrent['url'] === $item['url']) aria-current="page" @endif>
                                <i class="fas {{ $item['icon'] }}" aria-hidden="true"></i>
                                <span>{{ $item['title'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>
</aside>
