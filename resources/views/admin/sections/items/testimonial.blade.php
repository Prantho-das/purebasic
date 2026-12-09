<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Review'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-7 cms-field mb-md-0">
                <label class="cms-label">Student review <span class="cms-req">*</span></label>
                <select name="problem_id[]" class="form-control" required>
                    <option value="">— Choose a review —</option>
                    @foreach ($problems as $p)
                        <option value="{{ $p->id }}" {{ ($item['problem_id'] ?? null) == $p->id ? 'selected' : '' }}>{{ $p->name ?: 'Student' }}: {{ \Illuminate\Support\Str::limit(strip_tags($p->review), 70) }}</option>
                    @endforeach
                </select>
                <div class="cms-hint">Reviews come from <a href="{{ url('/admin/all/review') }}" target="_blank">Reviews</a>.</div>
            </div>
            <div class="col-md-5">
                @include('admin.sections.items._image', ['label' => 'Student photo', 'field' => 'testimonial_image[]', 'existing' => 'testimonial_existing_image[]', 'path' => $item['image'] ?? null])
            </div>
        </div>
    </div>
</div>
