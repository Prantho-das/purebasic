<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Book'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-6">
                <div class="cms-field">
                    <label class="cms-label">Book <span class="cms-req">*</span></label>
                    <select name="book_id[]" class="form-control" required>
                        <option value="">— Choose a book —</option>
                        @foreach ($books as $b)
                            <option value="{{ $b->id }}" {{ ($item['book_id'] ?? null) == $b->id ? 'selected' : '' }}>{{ $b->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="cms-field mb-md-0">
                    <label class="cms-label">Tag</label>
                    <input type="text" name="book_name[]" class="form-control" value="{{ $item['book_name'] ?? '' }}" placeholder="e.g. Bestseller">
                    <div class="cms-hint">Optional small label shown above the book title.</div>
                </div>
            </div>
            <div class="col-md-6">
                @include('admin.sections.items._image', ['label' => 'Cover image', 'field' => 'book_image[]', 'existing' => 'book_existing_image[]', 'path' => $item['image'] ?? null])
            </div>
        </div>
    </div>
</div>
