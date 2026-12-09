<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Notice'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-7 cms-field mb-md-0">
                <label class="cms-label">Notice <span class="cms-req">*</span></label>
                <select name="notice_id[]" class="form-control" required>
                    <option value="">— Choose a notice —</option>
                    @foreach ($notices as $n)
                        <option value="{{ $n->id }}" {{ ($item['notice_id'] ?? null) == $n->id ? 'selected' : '' }}>{{ $n->batch_name ? $n->batch_name . ': ' : '' }}{{ \Illuminate\Support\Str::limit(strip_tags($n->notice), 70) }}</option>
                    @endforeach
                </select>
                <div class="cms-hint">Notices come from <a href="{{ url('/admin/all/notice') }}" target="_blank">Notice</a>.</div>
            </div>
            <div class="col-md-5">
                @include('admin.sections.items._image', ['label' => 'Image', 'field' => 'notice_image[]', 'existing' => 'notice_existing_image[]', 'path' => $item['image'] ?? null])
            </div>
        </div>
    </div>
</div>
