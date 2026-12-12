{{-- One settings field: $key, $label, optional $hint, $placeholder, $rows (textarea), $max, $col (bootstrap col class). --}}
<div class="{{ $col ?? 'col-md-6' }} cms-field">
    <label class="cms-label" for="s-{{ $key }}">{{ $label }}</label>
    @if (!empty($rows))
        <textarea id="s-{{ $key }}" name="s[{{ $key }}]" class="form-control" rows="{{ $rows }}" maxlength="{{ $max ?? 600 }}" placeholder="{{ $placeholder ?? '' }}">{{ old('s.' . $key, $settings[$key] ?? '') }}</textarea>
    @else
        <input id="s-{{ $key }}" type="text" name="s[{{ $key }}]" class="form-control" maxlength="{{ $max ?? 160 }}" value="{{ old('s.' . $key, $settings[$key] ?? '') }}" placeholder="{{ $placeholder ?? '' }}">
    @endif
    @if (!empty($hint))<div class="cms-hint">{{ $hint }}</div>@endif
</div>
