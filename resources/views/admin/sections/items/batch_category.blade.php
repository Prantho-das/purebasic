<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Category'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-6 cms-field mb-md-0">
                <label class="cms-label">Course category <span class="cms-req">*</span></label>
                <select name="batch_category_id[]" class="form-control" required>
                    <option value="">— Choose a category —</option>
                    @foreach ($batch_categories as $c)
                        <option value="{{ $c->id }}" {{ ($item['batch_category_id'] ?? null) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
                <div class="cms-hint">The number of courses is counted automatically when you save.</div>
            </div>
            <div class="col-md-6">
                @include('admin.sections.items._image', ['label' => 'Card image', 'field' => 'batch_image[]', 'existing' => 'batch_existing_image[]', 'path' => $item['image'] ?? null])
            </div>
        </div>
    </div>
</div>
