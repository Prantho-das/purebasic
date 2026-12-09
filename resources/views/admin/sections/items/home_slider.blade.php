<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Slide'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-5 cms-field">
                @include('admin.sections.items._image', ['label' => 'Background image', 'field' => 'slide_main_image[]', 'existing' => 'slide_existing_image[]', 'path' => $item['main_image'] ?? null, 'hint' => 'Wide image works best. Up to 4 MB.'])
            </div>
            <div class="col-md-7">
                <div class="cms-field">
                    <label class="cms-label">Title <span class="cms-req">*</span></label>
                    <input type="text" name="slide_title[]" class="form-control" value="{{ $item['title'] ?? '' }}" required>
                </div>
                <div class="cms-field">
                    <label class="cms-label">Subtitle</label>
                    <input type="text" name="slide_subtitle[]" class="form-control" value="{{ $item['subtitle'] ?? '' }}">
                </div>
            </div>
            <div class="col-md-6 cms-field mb-0">
                <label class="cms-label">Button text</label>
                <input type="text" name="slide_enroll_text[]" class="form-control" value="{{ $item['enroll_text'] ?? '' }}" placeholder="Click to Enroll in 30+ Free courses">
            </div>
            <div class="col-md-6 cms-field mb-0">
                <label class="cms-label">Button link</label>
                <input type="text" name="slide_enroll_link[]" class="form-control" value="{{ $item['enroll_link'] ?? '' }}" placeholder="https://...">
            </div>
        </div>
    </div>
</div>
