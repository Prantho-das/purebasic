<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Feature'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-3 cms-field mb-md-0">
                <label class="cms-label">Icon</label>
                @include('admin.sections.settings._icon', ['field' => 'feature_icon[]', 'value' => $item['icon'] ?? 'star'])
            </div>
            <div class="col-md-4 cms-field mb-md-0">
                <label class="cms-label">Name <span class="cms-req">*</span></label>
                <input type="text" name="feature_name[]" class="form-control" maxlength="60" value="{{ $item['name'] ?? '' }}" placeholder="e.g. Live classes" required>
            </div>
            <div class="col-md-5 cms-field mb-0">
                <label class="cms-label">One line of text</label>
                <input type="text" name="feature_desc[]" class="form-control" maxlength="200" value="{{ $item['desc'] ?? '' }}" placeholder="e.g. Join scheduled classes and ask mentors questions.">
            </div>
        </div>
    </div>
</div>
