{{-- One hero slide. Course cards inside it use data-name="items[__S__][__C__][...]"; JS turns that into real names. --}}
<div class="cms-item cms-hero-slide">
    @include('admin.sections.items._head', ['label' => 'Slide'])
    <div class="cms-item-body">
        <div class="row">
            <div class="col-md-7 cms-field">
                <label class="cms-label">Headline <span class="cms-req">*</span></label>
                <input type="text" name="slide_title[]" class="form-control" value="{{ $item['title'] ?? '' }}" placeholder="e.g. Crack your BCS exam with confidence" required>
            </div>
            <div class="col-md-5 cms-field">
                <label class="cms-label">Red badge text</label>
                <input type="text" name="slide_promotion_title[]" class="form-control" value="{{ $item['promotion_title'] ?? '' }}" placeholder="e.g. 50% OFF this week">
            </div>
            <div class="col-md-7 cms-field">
                <label class="cms-label">Button text</label>
                <input type="text" name="enroll_text[]" class="form-control" value="{{ $item['enroll_text'] ?? '' }}" placeholder="Click To Enroll In 30+ Free Courses">
            </div>
            <div class="col-md-5 cms-field">
                <label class="cms-label">Button link</label>
                <input type="text" name="enroll_link[]" class="form-control" value="{{ $item['enroll_link'] ?? '' }}" placeholder="https://...">
            </div>
        </div>

        <div class="cms-subtitle">Course cards <span class="text-muted font-weight-normal text-capitalize">(4 look best)</span></div>
        <div class="cms-repeater" data-template="tpl-hero-card" data-prefill="4">
            <div class="cms-list" data-empty="No course cards on this slide.">@foreach ($item['items'] ?? [] as $card)@include('admin.sections.items.hero_card', ['card' => $card])@endforeach</div>
            <button type="button" class="cms-add cms-add-sm"><i class="fas fa-plus"></i> Add course card</button>
        </div>
    </div>
</div>
