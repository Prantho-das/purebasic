<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Counter'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-7 cms-field mb-md-0">
                <label class="cms-label">Label <span class="cms-req">*</span></label>
                <input type="text" name="item_type[]" class="form-control" value="{{ $item['type'] ?? '' }}" placeholder="e.g. Students enrolled" required>
            </div>
            <div class="col-md-5 cms-field mb-0">
                <label class="cms-label">Number <span class="cms-req">*</span></label>
                <input type="text" name="item_label[]" class="form-control" value="{{ $item['label'] ?? '' }}" placeholder="e.g. 5000" required>
                <div class="cms-hint">A “+” is added automatically (5000 &rarr; 5000+).</div>
            </div>
        </div>
    </div>
</div>
