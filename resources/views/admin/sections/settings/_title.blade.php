{{-- Heading of a new-design section, saved together with its content. --}}
<div class="cms-field">
    <label class="cms-label">{{ $label ?? 'Heading' }} <span class="cms-req">*</span></label>
    <input type="text" name="section_title" class="form-control" value="{{ old('section_title', $section->title) }}" maxlength="255" required>
    @if (!empty($hint))<div class="cms-hint">{{ $hint }}</div>@endif
</div>
