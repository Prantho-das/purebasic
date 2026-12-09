{{-- Password input with a show/hide button. ['name', 'id', 'label', 'autocomplete', 'error' (optional, HTML)] --}}
<div class="sp-field {{ $class ?? '' }}">
    <label for="{{ $id }}">{{ $label }}</label>
    <div class="au-pass">
        <input type="password" id="{{ $id }}" name="{{ $name }}" autocomplete="{{ $autocomplete ?? 'current-password' }}" required
               @if (!empty($minlength)) minlength="{{ $minlength }}" @endif
               @if (!empty($error)) aria-invalid="true" aria-describedby="err-{{ $id }}" @endif>
        <button type="button" class="au-pass__toggle" aria-label="Show password" aria-pressed="false" data-au-toggle="{{ $id }}">
            <svg class="is-on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="is-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M9.9 4.2A10 10 0 0 1 12 4c6.5 0 10 8 10 8a17 17 0 0 1-2.2 3.2M6.6 6.6C3.9 8.4 2 12 2 12s3.5 8 10 8a9.7 9.7 0 0 0 5.4-1.6"/><path d="M14.1 14.1a3 3 0 1 1-4.2-4.2"/><path d="m2 2 20 20"/></svg>
        </button>
    </div>
    @if (!empty($error))<p class="sp-field__error" id="err-{{ $id }}">{{ $error }}</p>@endif
</div>
