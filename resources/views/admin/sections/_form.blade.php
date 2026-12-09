{{-- Shared by create.blade.php and edit.blade.php. Needs $section (may be a new, unsaved model). --}}
@php
    $currentType = old('section_type', $section->section_type);
    $isNew = !$section->exists;
@endphp

<div class="row">
    <div class="col-lg-8">
        <div class="cms-card">
            <h2 class="cms-card-title"><i class="fas fa-shapes"></i> 1. What kind of section is this? <span class="cms-req">*</span></h2>
            @unless ($isNew)
                <div class="cms-alert cms-alert-warning">
                    <i class="fas fa-exclamation-triangle" aria-hidden="true"></i><div>
                    Changing the type <strong>removes the current content</strong> of this section ({{ $section->stored_item_count }} {{ \Illuminate\Support\Str::plural($section->type_info['item'], $section->stored_item_count) }}), because each type stores different information.</div>
                </div>
            @endunless
            <div class="cms-tiles" id="type-picker" data-original="{{ $section->section_type }}">
                @foreach (\App\HomeSection::TYPES as $key => $type)
                    <label class="mb-0" style="position:relative">
                        <input type="radio" class="cms-type-input" name="section_type" value="{{ $key }}" {{ $currentType === $key ? 'checked' : '' }} required>
                        <span class="cms-tile">
                            <span class="cms-tile-icon"><i class="fas {{ $type['icon'] }}"></i></span>
                            <span><strong>{{ $type['label'] }}</strong><small>{{ $type['hint'] }}</small></span>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="cms-card">
            <h2 class="cms-card-title"><i class="fas fa-heading"></i> 2. Heading shown on the website</h2>
            <div class="cms-field">
                <label for="title">Title <span class="cms-req">*</span></label>
                <input type="text" id="title" name="title" class="form-control {{ $errors->has('title') ? 'is-invalid' : '' }}"
                    value="{{ old('title', $section->title) }}" placeholder="e.g. Meet Our Mentors" required maxlength="255">
            </div>
            <div class="cms-field">
                <label for="subtitle">Subtitle</label>
                <input type="text" id="subtitle" name="subtitle" class="form-control" value="{{ old('subtitle', $section->subtitle) }}"
                    placeholder="e.g. Learn from the best teachers in the country">
                <div class="cms-hint">Optional. A short line shown with the title.</div>
            </div>
            <div class="cms-field mb-0">
                <label for="primary_link">Button link</label>
                <input type="text" id="primary_link" name="primary_link" class="form-control" value="{{ old('primary_link', $section->primary_link) }}"
                    placeholder="https://... or /courses">
                <div class="cms-hint">Optional. Where the section’s “See details” button goes (used by some section types).</div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="cms-card">
            <h2 class="cms-card-title"><i class="fas fa-eye"></i> Visibility &amp; position</h2>
            <div class="cms-field">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
                        {{ old('is_active', $section->is_active) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="is_active">Show on the homepage</label>
                </div>
                <div class="cms-hint">Turn off to hide the section without deleting it.</div>
            </div>
            <div class="cms-field mb-0">
                <label for="order_num">Position <span class="cms-req">*</span></label>
                <input type="number" id="order_num" name="order_num" min="0" class="form-control" style="max-width:120px"
                    value="{{ old('order_num', $section->order_num) }}" required>
                <div class="cms-hint">Lower numbers appear higher on the page. You can also reorder with the arrows on the section list.</div>
            </div>
        </div>

        <div class="cms-card">
            <h2 class="cms-card-title"><i class="fas fa-image"></i> Section image</h2>
            <div class="cms-image">
                <div class="cms-image-preview" id="main-image-preview">
                    @if ($section->main_image)
                        <img src="{{ asset('storage/' . $section->main_image) }}" alt="">
                    @else
                        <i class="far fa-image"></i>
                    @endif
                </div>
                <div class="cms-image-body">
                    <input type="file" name="main_image" accept="image/*" data-preview="#main-image-preview">
                    <div class="cms-hint">Optional. JPG or PNG, up to 4 MB.</div>
                    @if ($section->main_image)
                        <div class="custom-control custom-checkbox mt-1">
                            <input type="checkbox" class="custom-control-input" id="remove_main_image" name="remove_main_image" value="1">
                            <label class="custom-control-label small" for="remove_main_image">Remove current image</label>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<div class="cms-savebar">
    <a href="{{ route('admin.sections.index') }}" class="btn btn-light">Cancel</a>
    <button type="submit" class="btn btn-primary">
        @if ($isNew)
            Create &amp; add content <i class="fas fa-arrow-right"></i>
        @else
            <i class="fas fa-save"></i> Save changes
        @endif
    </button>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // live preview for the image picker
        document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
            input.addEventListener('change', function () {
                var box = document.querySelector(input.dataset.preview);
                if (input.files && input.files[0]) {
                    box.innerHTML = '<img alt="" src="' + URL.createObjectURL(input.files[0]) + '">';
                }
            });
        });

        // confirm before a type change wipes existing content
        var picker = document.getElementById('type-picker');
        var original = picker.dataset.original;
        var form = picker.closest('form');
        @unless ($isNew)
        form.addEventListener('submit', function (e) {
            var chosen = form.querySelector('input[name=section_type]:checked');
            if (original && chosen && chosen.value !== original &&
                !confirm('You changed the section type. The current content of this section will be removed. Continue?')) {
                e.preventDefault();
            }
        });
        @endunless

        // pre-fill the title from the chosen type when creating
        @if ($isNew)
        var title = document.getElementById('title');
        picker.addEventListener('change', function (e) {
            if (!title.value || title.dataset.auto === '1') {
                title.value = e.target.closest('label').querySelector('strong').textContent;
                title.dataset.auto = '1';
            }
        });
        title.addEventListener('input', function () { title.dataset.auto = '0'; });
        @endif
    });
</script>
