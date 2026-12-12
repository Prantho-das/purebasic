<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Step'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-4 cms-field mb-md-0">
                <label class="cms-label">Title <span class="cms-req">*</span></label>
                <input type="text" name="step_title[]" class="form-control" maxlength="80" value="{{ $item['title'] ?? '' }}" placeholder="e.g. Pick a batch" required>
            </div>
            <div class="col-md-8 cms-field mb-0">
                <label class="cms-label">Text</label>
                <input type="text" name="step_text[]" class="form-control" maxlength="300" value="{{ $item['text'] ?? '' }}" placeholder="e.g. Choose your track and the batch that fits your exam.">
            </div>
        </div>
    </div>
</div>
