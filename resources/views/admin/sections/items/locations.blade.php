<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Location'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-5 cms-field mb-md-0">
                <label class="cms-label">Branch name <span class="cms-req">*</span></label>
                <input type="text" name="location_name[]" class="form-control" value="{{ $item['name'] ?? '' }}" placeholder="e.g. Uttara" required>
            </div>
            <div class="col-md-7 cms-field mb-0">
                <label class="cms-label">Google Maps link</label>
                <input type="text" name="location_map[]" class="form-control" value="{{ $item['map_location'] ?? '' }}" placeholder="https://maps.app.goo.gl/...">
                <div class="cms-hint">In Google Maps, open the place, click <em>Share</em> &rarr; <em>Copy link</em>, and paste it here.</div>
            </div>
        </div>
    </div>
</div>
