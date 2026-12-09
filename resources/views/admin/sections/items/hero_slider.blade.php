{{-- One hero slide. Course cards inside it use data-name="items[__S__][__C__][...]"; JS turns that into real names. --}}
<div class="cms-item cms-hero-slide">
    <div class="cms-item-head">
        <button type="button" class="cms-icon-btn hero-toggle" title="Show or hide this slide" aria-expanded="true"><i class="fas fa-chevron-down"></i></button>
        <strong>Slide <span class="cms-item-num"></span> <span class="hero-summary"></span></strong>
        <button type="button" class="cms-icon-btn cms-up" title="Move up"><i class="fas fa-arrow-up"></i></button>
        <button type="button" class="cms-icon-btn cms-down" title="Move down"><i class="fas fa-arrow-down"></i></button>
        <button type="button" class="cms-icon-btn danger cms-remove" title="Remove slide"><i class="fas fa-trash-alt"></i></button>
    </div>
    <div class="cms-item-body">
        <div class="row">
            <div class="col-xl-8">
                <div class="row">
                    <div class="col-md-8 cms-field">
                        <label class="cms-label">Headline <span class="cms-req">*</span></label>
                        <input type="text" name="slide_title[]" class="form-control hero-in-title" value="{{ $item['title'] ?? '' }}" placeholder="e.g. Online post-graduation batches for dental students" required>
                    </div>
                    <div class="col-md-4 cms-field">
                        <label class="cms-label">Red badge <span class="cms-hint d-inline">(optional)</span></label>
                        <input type="text" name="slide_promotion_title[]" class="form-control hero-in-badge" value="{{ $item['promotion_title'] ?? '' }}" placeholder="e.g. Admission open" maxlength="40">
                        <div class="cms-hint hero-badge-hint">Short text fits best on phones.</div>
                    </div>
                    <div class="col-md-6 cms-field">
                        <label class="cms-label">Link text at the bottom</label>
                        <input type="text" name="enroll_text[]" class="form-control hero-in-btn" value="{{ $item['enroll_text'] ?? '' }}" placeholder="e.g. See all courses">
                    </div>
                    <div class="col-md-6 cms-field">
                        <label class="cms-label">It opens</label>
                        <input type="text" name="enroll_link[]" class="form-control" list="hero-links" value="{{ $item['enroll_link'] ?? '' }}" placeholder="Pick a page or paste a link">
                        <div class="cms-hint">Start typing to pick a page, e.g. “All courses”.</div>
                    </div>
                </div>

                <div class="hero-cards-head">
                    <span class="cms-subtitle mb-0">Course cards</span>
                    <span class="hero-card-count"></span>
                </div>
                <div class="cms-repeater" data-template="tpl-hero-card" data-prefill="4">
                    <div class="cms-list hero-card-grid" data-empty="No cards on this slide yet.">@foreach ($item['items'] ?? [] as $card)@include('admin.sections.items.hero_card', ['card' => $card])@endforeach</div>
                    <button type="button" class="cms-add cms-add-sm"><i class="fas fa-plus"></i> Add card</button>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="hero-preview-wrap">
                    <div class="cms-label mb-2"><i class="far fa-eye"></i> Preview</div>
                    <div class="hero-preview" aria-hidden="true">
                        <span class="hp-badge"></span>
                        <div class="hp-title"></div>
                        <div class="hp-cards"></div>
                        <div class="hp-link"></div>
                    </div>
                    <div class="cms-hint mt-2">A rough preview. Save, then use “View homepage” to see the real slide.</div>
                </div>
            </div>
        </div>
    </div>
</div>
