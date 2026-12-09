{{-- @component('admin.components.page-header', ['title' => 'Students', 'sub' => '1,204 active']) actions @endcomponent --}}
<div class="ad-page-header">
    <div>
        <h1 class="ad-page-header__title">{{ $title }}</h1>
        @if(!empty($sub))
            <p class="ad-page-header__sub">{{ $sub }}</p>
        @endif
    </div>
    @if(trim($slot) !== '')
        <div class="ad-page-header__actions">{{ $slot }}</div>
    @endif
</div>
