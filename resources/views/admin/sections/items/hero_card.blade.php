@php $cardType = $card['type'] ?? 'course'; @endphp
<div class="cms-item cms-hero-card">
    @include('admin.sections.items._head', ['label' => 'Card'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-3 cms-field">
                <label class="cms-label">Links to</label>
                <select class="form-control cms-card-type" data-name="items[__S__][__C__][type]">
                    <option value="course" {{ $cardType === 'course' ? 'selected' : '' }}>A course</option>
                    <option value="custom" {{ $cardType === 'custom' ? 'selected' : '' }}>Custom link</option>
                </select>
            </div>
            <div class="col-md-4 cms-field when-course">
                <label class="cms-label">Course</label>
                <select class="form-control" data-name="items[__S__][__C__][course_id]">
                    <option value="">— Choose a course —</option>
                    @foreach ($batches as $b)
                        <option value="{{ $b->id }}" {{ ($card['course_id'] ?? null) == $b->id ? 'selected' : '' }}>{{ $b->plan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 when-custom">
                <div class="cms-field">
                    <label class="cms-label">Card name</label>
                    <input type="text" class="form-control" data-name="items[__S__][__C__][custom_name]" value="{{ $card['custom_name'] ?? '' }}" placeholder="e.g. Complete Grammar">
                </div>
                <div class="cms-field">
                    <label class="cms-label">Link</label>
                    <input type="text" class="form-control" data-name="items[__S__][__C__][custom_link]" value="{{ $card['custom_link'] ?? '' }}" placeholder="https://...">
                </div>
            </div>
            <div class="col-md-5 cms-field">
                @include('admin.sections.items._image', ['attr' => 'data-name', 'field' => 'item_image[__S__][__C__]', 'existing' => 'items[__S__][__C__][existing_image]', 'path' => $card['image'] ?? null])
            </div>
        </div>
    </div>
</div>
