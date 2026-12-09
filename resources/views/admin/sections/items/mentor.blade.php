<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Mentor'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-5 cms-field">
                @include('admin.sections.items._image', ['label' => 'Photo', 'field' => 'mentor_image[]', 'existing' => 'mentor_existing_image[]', 'path' => $item['image'] ?? null])
            </div>
            <div class="col-md-7">
                <div class="cms-field">
                    <label class="cms-label">Mentor <span class="cms-req">*</span></label>
                    <select name="mentor_name[]" class="form-control" required>
                        <option value="">— Choose a mentor —</option>
                        @foreach ($mentors as $m)
                            <option value="{{ $m->id }}" {{ ($item['mentor_id'] ?? $item['name'] ?? null) == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                        @endforeach
                    </select>
                    <div class="cms-hint">Missing someone? <a href="{{ url('/admin/add/mentor') }}" target="_blank">Add a mentor</a>, then reload this page.</div>
                </div>
                <div class="cms-field">
                    <label class="cms-label">YouTube video</label>
                    <input type="url" name="mentor_youtube_url[]" class="form-control" value="{{ $item['youtube_url'] ?? '' }}"
                        placeholder="https://www.youtube.com/watch?v=...">
                </div>
            </div>
            <div class="col-12 cms-field mb-0">
                <label class="cms-label">Short bio</label>
                <textarea name="mentor_bio[]" class="form-control" rows="2" placeholder="e.g. 10 years of teaching English at DU">{{ $item['bio'] ?? '' }}</textarea>
            </div>
        </div>
    </div>
</div>
