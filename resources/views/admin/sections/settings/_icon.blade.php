{{-- Icon picker for a repeatable row: $field (input name), $value. --}}
<select name="{{ $field }}" class="form-control">
    @foreach (\App\Support\HomeIcons::options() as $key => $label)
        <option value="{{ $key }}" {{ ($value ?? '') === $key ? 'selected' : '' }}>{{ $label }}</option>
    @endforeach
</select>
