@php $chosen = array_map('intval', (array) ($item['categories'] ?? [])); @endphp
<div class="cms-item">
    @include('admin.sections.items._head', ['label' => 'Track'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-4 cms-field">
                <label class="cms-label">Track name <span class="cms-req">*</span></label>
                <input type="text" name="track_name[]" class="form-control" maxlength="40" value="{{ $item['name'] ?? '' }}" placeholder="e.g. Dentistry" required>
            </div>
            <div class="col-md-5 cms-field">
                <label class="cms-label">Short line</label>
                <input type="text" name="track_sub[]" class="form-control" maxlength="120" value="{{ $item['sub'] ?? '' }}" placeholder="e.g. BDS, FCPS, MS and clinical workshops">
            </div>
            <div class="col-md-3 cms-field">
                <label class="cms-label">Icon</label>
                @include('admin.sections.settings._icon', ['field' => 'track_icon[]', 'value' => $item['icon'] ?? 'star'])
            </div>
            <div class="col-12 cms-field mb-0">
                <label class="cms-label">Course categories in this track</label>
                @if (empty($trackCategories))
                    <div class="cms-hint">No course categories yet. <a href="{{ route('admin.batch-categories.index') }}" target="_blank">Create categories</a>, then reload this page.</div>
                @else
                    <div class="cms-checks">
                        @foreach ($trackCategories as $cat)
                            <label class="cms-check">
                                <input type="checkbox" data-name="track_categories[__I__][]" value="{{ $cat['id'] }}" {{ in_array($cat['id'], $chosen, true) ? 'checked' : '' }}>
                                <span>{{ $cat['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
