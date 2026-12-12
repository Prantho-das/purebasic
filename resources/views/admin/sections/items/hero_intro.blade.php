<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Number'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-4 cms-field mb-md-0">
                <label class="cms-label">Number comes from</label>
                <select name="stat_source[]" class="form-control">
                    <option value="text" {{ ($item['source'] ?? 'text') === 'text' ? 'selected' : '' }}>What I type</option>
                    <option value="batches" {{ ($item['source'] ?? '') === 'batches' ? 'selected' : '' }}>Courses on the website (counted)</option>
                    <option value="students" {{ ($item['source'] ?? '') === 'students' ? 'selected' : '' }}>Registered students (counted)</option>
                </select>
            </div>
            <div class="col-md-3 cms-field mb-md-0">
                <label class="cms-label">Number</label>
                <input type="text" name="stat_value[]" class="form-control" maxlength="30" value="{{ $item['value'] ?? '' }}" placeholder="e.g. 2016">
                <div class="cms-hint">Only for “What I type”.</div>
            </div>
            <div class="col-md-5 cms-field mb-0">
                <label class="cms-label">Label <span class="cms-req">*</span></label>
                <input type="text" name="stat_label[]" class="form-control" maxlength="60" value="{{ $item['label'] ?? '' }}" placeholder="e.g. Teaching since" required>
            </div>
        </div>
    </div>
</div>
