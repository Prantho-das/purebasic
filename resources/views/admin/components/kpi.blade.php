{{-- @include('admin.components.kpi', ['label' => 'Pending payments', 'value' => 12, 'base' => 'oldest 3 days', 'icon' => 'fa-receipt', 'tone' => 'money|warn|null', 'href' => url(...), 'alert' => false]) --}}
@php($tag = !empty($href) ? 'a' : 'div')
<{{ $tag }} @if(!empty($href)) href="{{ $href }}" @endif @if(!empty($title)) title="{{ $title }}" @endif class="ad-card ad-kpi{{ !empty($alert) ? ' ad-kpi--alert' : '' }}">
    <span class="ad-kpi__label">
        @if(!empty($icon))<span class="ad-kpi__icon{{ !empty($tone) ? ' ad-kpi__icon--'.$tone : '' }}" aria-hidden="true"><i class="fas {{ $icon }}"></i></span>@endif
        {{ $label }}
    </span>
    <span class="ad-kpi__value">{{ $value === null ? '—' : $value }}</span>
    @if(!empty($base))<span class="ad-kpi__base">{{ $base }}</span>@endif
</{{ $tag }}>
