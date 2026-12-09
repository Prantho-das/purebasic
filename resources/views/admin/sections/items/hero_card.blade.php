@php $cardType = $card['type'] ?? 'course'; @endphp
<div class="cms-item cms-hero-card">
    <div class="cms-item-head">
        <strong>Card <span class="cms-item-num"></span></strong>
        <button type="button" class="cms-icon-btn cms-up" title="Move earlier"><i class="fas fa-arrow-up"></i></button>
        <button type="button" class="cms-icon-btn cms-down" title="Move later"><i class="fas fa-arrow-down"></i></button>
        <button type="button" class="cms-icon-btn danger cms-remove" title="Remove card"><i class="fas fa-trash-alt"></i></button>
    </div>
    <div class="cms-item-body">
        <div class="cms-segmented hero-type mb-3" role="radiogroup" aria-label="Card links to">
            <label><input type="radio" class="cms-card-type" value="course" data-name="items[__S__][__C__][type]" {{ $cardType === 'course' ? 'checked' : '' }}><span><i class="fas fa-graduation-cap"></i> A course</span></label>
            <label><input type="radio" class="cms-card-type" value="custom" data-name="items[__S__][__C__][type]" {{ $cardType === 'custom' ? 'checked' : '' }}><span><i class="fas fa-link"></i> Any link</span></label>
        </div>

        <div class="cms-field when-course">
            <label class="cms-label">Course</label>
            <select class="form-control hero-in-course" data-name="items[__S__][__C__][course_id]">
                <option value="">Choose a course…</option>
                @foreach ($heroCourses as $group => $courses)
                    <optgroup label="{{ $group }}">
                        @foreach ($courses as $id => $label)
                            <option value="{{ $id }}" {{ ($card['course_id'] ?? null) == $id ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <div class="cms-hint">The card shows the course name and opens its page.</div>
        </div>

        <div class="when-custom">
            <div class="cms-field">
                <label class="cms-label">Card name</label>
                <input type="text" class="form-control hero-in-custom" data-name="items[__S__][__C__][custom_name]" value="{{ $card['custom_name'] ?? '' }}" placeholder="e.g. Free demo class">
            </div>
            <div class="cms-field">
                <label class="cms-label">It opens</label>
                <input type="text" class="form-control" list="hero-links" data-name="items[__S__][__C__][custom_link]" value="{{ $card['custom_link'] ?? '' }}" placeholder="Pick a page or paste a link">
            </div>
        </div>

        <div class="cms-field mb-0 hero-card-image">
            @include('admin.sections.items._image', ['attr' => 'data-name', 'field' => 'item_image[__S__][__C__]', 'existing' => 'items[__S__][__C__][existing_image]', 'path' => $card['image'] ?? null, 'label' => 'Icon', 'hint' => 'Optional. A default icon is used if empty.'])
        </div>
    </div>
</div>
