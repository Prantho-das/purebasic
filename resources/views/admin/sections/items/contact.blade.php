<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Row'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-3 cms-field mb-md-0">
                <label class="cms-label">Label <span class="cms-req">*</span></label>
                <input type="text" name="row_label[]" class="form-control" maxlength="60" value="{{ $item['label'] ?? '' }}" placeholder="e.g. WhatsApp" required>
            </div>
            <div class="col-md-5 cms-field mb-md-0">
                <label class="cms-label">Text <span class="cms-req">*</span></label>
                <textarea name="row_value[]" class="form-control" rows="1" maxlength="400" placeholder="e.g. +880 1638-885050" required>{{ $item['value'] ?? '' }}</textarea>
                <div class="cms-hint">Several values? Separate them with “ · ”.</div>
            </div>
            <div class="col-md-4 cms-field mb-0">
                <label class="cms-label">Link (optional)</label>
                <input type="text" name="row_link[]" class="form-control" maxlength="500" value="{{ $item['link'] ?? '' }}" placeholder="https://wa.me/8801638885050">
            </div>
        </div>
    </div>
</div>
