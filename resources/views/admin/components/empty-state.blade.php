{{-- @include('admin.components.empty-state', ['icon' => 'fa-search', 'title' => 'No students found', 'text' => '...']) --}}
<div class="ad-empty">
    <div class="ad-empty__icon" aria-hidden="true"><i class="fas {{ $icon ?? 'fa-inbox' }}"></i></div>
    <div class="ad-empty__title">{{ $title }}</div>
    @if(!empty($text))
        <div>{{ $text }}</div>
    @endif
</div>
