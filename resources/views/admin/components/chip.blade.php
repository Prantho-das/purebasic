{{-- @include('admin.components.chip', ['tone' => 'success|warning|danger|neutral|info', 'label' => 'Approved']) --}}
<span class="ad-chip ad-chip--{{ $tone ?? 'neutral' }}">{{ $label }}</span>
