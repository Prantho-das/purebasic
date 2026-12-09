{{--
    Image picker with preview.
    $field     – file input name       $existing – hidden input that carries the current path
    $path      – current image path    $attr     – 'name' (default) or 'data-name' for renumbered fields
--}}
@php $attr = $attr ?? 'name'; @endphp
<label class="cms-label">{{ $label ?? 'Image' }}</label>
<div class="cms-image">
    <div class="cms-image-preview">
        @if (!empty($path))
            <img src="{{ asset('storage/' . $path) }}" alt="">
        @else
            <i class="far fa-image"></i>
        @endif
    </div>
    <div class="cms-image-body">
        <input type="file" accept="image/*" class="cms-file" {{ $attr }}="{{ $field }}">
        <input type="hidden" {{ $attr }}="{{ $existing }}" value="{{ $path ?? '' }}">
        <div class="cms-hint">{{ !empty($path) ? 'Choose a file only if you want to replace it.' : ($hint ?? 'JPG or PNG, up to 2 MB.') }}</div>
    </div>
</div>
