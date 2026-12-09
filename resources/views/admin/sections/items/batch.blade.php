<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Batch'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-6 cms-field mb-md-0">
                <label class="cms-label">Batch <span class="cms-req">*</span></label>
                <select name="batch_id[]" class="form-control" required>
                    <option value="">— Choose a batch —</option>
                    @foreach ($batches as $b)
                        <option value="{{ $b->id }}" {{ ($item['batch_id'] ?? null) == $b->id ? 'selected' : '' }}>{{ $b->plan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                @include('admin.sections.items._image', ['label' => 'Card image', 'field' => 'batch_image[]', 'existing' => 'batch_existing_image[]', 'path' => $item['image'] ?? null])
            </div>
        </div>
    </div>
</div>
