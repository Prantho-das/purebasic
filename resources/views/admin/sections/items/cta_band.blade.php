<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Button'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-4 cms-field mb-md-0">
                <label class="cms-label">Button text <span class="cms-req">*</span></label>
                <input type="text" name="button_text[]" class="form-control" maxlength="60" value="{{ $item['text'] ?? '' }}" placeholder="e.g. Watch a free lecture" required>
            </div>
            <div class="col-md-5 cms-field mb-md-0">
                <label class="cms-label">Link</label>
                <input type="text" name="button_link[]" class="form-control" maxlength="500" value="{{ $item['link'] ?? '' }}" placeholder="/student/login">
            </div>
            <div class="col-md-3 cms-field mb-0">
                <label class="cms-label">Colour</label>
                <select name="button_style[]" class="form-control">
                    <option value="primary" {{ ($item['style'] ?? 'primary') === 'primary' ? 'selected' : '' }}>Yellow</option>
                    <option value="light" {{ ($item['style'] ?? '') === 'light' ? 'selected' : '' }}>White</option>
                </select>
            </div>
        </div>
    </div>
</div>
