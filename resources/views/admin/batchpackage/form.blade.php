@extends('layouts.admin')
{{-- Add / edit a course card (BatchpackateController). Field names map to the numbered columns in BatchpackateController::FIELDS. --}}
@php
    $editing = (bool) $card->id;
    $fields = \App\Http\Controllers\BatchpackateController::FIELDS;
    // Stored value for display: the old 'null' text means empty.
    $stored = function ($input) use ($card, $fields) {
        $value = $card->getOriginal($fields[$input][0]) ?? $card->getAttributes()[$fields[$input][0]] ?? null;
        return (is_null($value) || trim($value) === 'null') ? '' : $value;
    };
    $v = function ($f) use ($stored, $fields) { return old($f, isset($fields[$f]) ? $stored($f) : null); };
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback">' . e($errors->first($f)) . '</div>' : ''; };
    $isLink = function ($value) { return $value === '' || preg_match('#^https?://#i', trim($value)); };
    $batchId = (string) old('batch_id', $card->batch_id);
    $category = (string) old('batch_category', $card->batch_category);
    $shown = $errors->any() ? (bool) old('showing_status') : (bool) $card->showing_status;
    $root = $v('root_batch');
    $rootIsBatch = $root === '' || ctype_digit((string) $root);
    $cover = $card->coverUrl();
    $links = [
        'content_link'  => ['Course content', 'Google Drive folder or the content page made under Course content.', url('/admin/course-content')],
        'schedule_link' => ['Class schedule', 'The schedule page made under Class schedules, or a Google Drive file.', url('/admin/schedules')],
        'group_link'    => ['Discussion group', 'WhatsApp or Telegram group. Shown to enrolled students only.', null],
        'live_link'     => ['Live class', 'Zoom or Google Meet address. Shown to enrolled students only.', null],
    ];
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit course card' : 'New course card',
        'sub' => $editing ? $card->title . ' · #' . $card->id : 'What the website shows for a batch: price, duration, links and cover photo',
    ])
        <a href="{{ url('/admin/batchPackage') }}" class="btn btn-secondary btn-sm">Back to course cards</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $editing ? url('/admin/batchPackage/edit/' . $card->id) : url('/admin/batchPackage/create') }}"
          enctype="multipart/form-data" class="ad-form" novalidate>
        @csrf
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-card">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-card">Course card</h2></div>
                    <div class="ad-card__body">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="b-batch">Batch</label>
                                <select id="b-batch" name="batch_id" required class="form-control{{ $err('batch_id') }}" data-batch-select>
                                    <option value="">Choose a batch</option>
                                    @foreach($batches as $b)
                                        <option value="{{ $b->id }}" @if($batchId === (string) $b->id) selected @endif>{{ $b->plan }} · #{{ $b->id }}{{ $b->status ? '' : ' (archived)' }}{{ isset($usedBy[$b->id]) ? ' · has a card' : '' }}</option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Students who enrol from this card join this batch.</small>
                                {!! $msg('batch_id') !!}
                            </div>
                            <div class="form-group col-md-6">
                                <label for="b-title">Title</label>
                                <input id="b-title" name="title" type="text" maxlength="255" required class="form-control{{ $err('title') }}" value="{{ old('title', $card->title) }}" data-title-input>
                                <small class="form-text text-muted">Filled from the batch name; change it if the website needs a shorter title.</small>
                                {!! $msg('title') !!}
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="b-coverage">Who it's for <span class="text-muted">(optional)</span></label>
                                <input id="b-coverage" name="coverage" type="text" maxlength="255" class="form-control{{ $err('coverage') }}" value="{{ $v('coverage') }}" placeholder="e.g. FCPS Part 1, MS, MD, DDS">
                                {!! $msg('coverage') !!}
                            </div>
                            <div class="form-group col-md-3">
                                <label for="b-duration">Duration <span class="text-muted">(optional)</span></label>
                                <input id="b-duration" name="duration" type="text" maxlength="255" class="form-control{{ $err('duration') }}" value="{{ $v('duration') }}" placeholder="e.g. 7 months">
                                {!! $msg('duration') !!}
                            </div>
                            <div class="form-group col-md-3">
                                <label for="b-category">Category</label>
                                <select id="b-category" name="batch_category" class="form-control{{ $err('batch_category') }}">
                                    @forelse($categories as $c)
                                        <option value="{{ $c->id }}" @if($category === (string) $c->id) selected @endif>{{ $c->name }}{{ $c->status ? '' : ' (inactive)' }}</option>
                                    @empty
                                        <option value="1" @if($category === '1') selected @endif>Category #1</option>
                                        <option value="2" @if($category === '2') selected @endif>Category #2</option>
                                    @endforelse
                                    @if($editing && $categories->isNotEmpty() && !$categories->contains('id', (int) $card->batch_category))
                                        <option value="{{ $card->batch_category }}" @if($category === (string) $card->batch_category) selected @endif>Category #{{ $card->batch_category }} (deleted)</option>
                                    @endif
                                </select>
                                {!! $msg('batch_category') !!}
                            </div>
                        </div>
                        <div class="form-group mb-0">
                            <label for="b-fees">Fees <span class="text-muted">(optional)</span></label>
                            <textarea id="b-fees" name="fees" rows="2" maxlength="2000" class="form-control{{ $err('fees') }}" aria-describedby="b-fees-help" placeholder="6500 Taka (Without Lecture Notes); 9500 Taka (With Lecture Notes)">{{ $v('fees') }}</textarea>
                            <small id="b-fees-help" class="form-text text-muted">One price per option, separated by a semicolon or a new line. The website lists each option on its own line.</small>
                            {!! $msg('fees') !!}
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-links">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-links">Links for students</h2></div>
                    <div class="ad-card__body">
                        <div class="form-row">
                            @foreach($links as $name => list($label, $help, $manage))
                                @php($value = $v($name))
                                <div class="form-group col-md-6">
                                    <label for="b-{{ $name }}">{{ $label }} <span class="text-muted">(optional)</span></label>
                                    <input id="b-{{ $name }}" name="{{ $name }}" type="text" inputmode="url" maxlength="255" class="form-control{{ $err($name) }}" value="{{ $value }}" placeholder="https://" aria-describedby="b-{{ $name }}-help">
                                    <small id="b-{{ $name }}-help" class="form-text text-muted">
                                        {{ $help }}
                                        @if($manage)<a href="{{ $manage }}">Manage</a>@endif
                                    </small>
                                    @if(!$isLink((string) $value))
                                        <small class="form-text ad-field-warn"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> Not a web address (old card text). Clear it or paste a link starting with https://.</small>
                                    @endif
                                    {!! $msg($name) !!}
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-lessons">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-lessons">Lessons</h2></div>
                    <div class="ad-card__body">
                        <div class="form-row">
                            <div class="form-group col-md-8">
                                <label for="b-root">Take lessons from</label>
                                <select id="b-root" name="root_batch" class="form-control{{ $err('root_batch') }}" aria-describedby="b-root-help">
                                    <option value="">This batch</option>
                                    @unless($rootIsBatch)
                                        <option value="{{ $root }}" selected>Keep old text: “{{ str_limit($root, 50) }}”</option>
                                    @endunless
                                    @foreach($batches as $b)
                                        <option value="{{ $b->id }}" @if($rootIsBatch && (string) $root === (string) $b->id) selected @endif>{{ $b->plan }} · #{{ $b->id }}</option>
                                    @endforeach
                                </select>
                                <small id="b-root-help" class="form-text text-muted">A repeat batch can show the lectures of an earlier batch instead of its own.</small>
                                {!! $msg('root_batch') !!}
                            </div>
                            <div class="form-group col-md-4">
                                <label for="b-week">First week <span class="text-muted">(optional)</span></label>
                                <input id="b-week" name="week_from" type="text" inputmode="numeric" maxlength="255" class="form-control{{ $err('week_from') }}" value="{{ $v('week_from') }}" aria-describedby="b-week-help">
                                <small id="b-week-help" class="form-text text-muted">“Week N” chapters are renumbered so this week shows as Week 1.</small>
                                @if($v('week_from') !== '' && !ctype_digit((string) $v('week_from')))
                                    <small class="form-text ad-field-warn"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i> Old card text, kept until you change it.</small>
                                @endif
                                {!! $msg('week_from') !!}
                            </div>
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-media">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-media">Cover photo and video</h2></div>
                    <div class="ad-card__body">
                        <div class="ad-cat-image">
                            <img data-image-preview alt="" src="{{ $cover ?: asset('assets/images/placeholder.svg') }}">
                            <div>
                                <label for="b-cover">Cover photo <span class="text-muted">(optional)</span></label>
                                <input id="b-cover" name="cover_image" type="file" accept="image/*" class="form-control-file{{ $err('cover_image') }}" data-image-input>
                                <small class="form-text text-muted">JPG, PNG or WebP, up to 4 MB. Leave empty to keep the current photo.</small>
                                @if($errors->has('cover_image'))<div class="invalid-feedback d-block">{{ $errors->first('cover_image') }}</div>@endif
                                @if($cover)
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" name="remove_cover" value="1" id="b-rm">
                                        <label class="form-check-label" for="b-rm">Remove the cover photo</label>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="form-group mt-3 mb-0">
                            <label for="b-video">Promotion video <span class="text-muted">(optional)</span></label>
                            <input id="b-video" name="promotion_video" type="text" inputmode="url" maxlength="255" class="form-control{{ $err('promotion_video') }}" value="{{ $v('promotion_video') }}" placeholder="https://www.youtube.com/watch?v=…">
                            <small class="form-text text-muted">A YouTube address; the course page plays it above the description.</small>
                            {!! $msg('promotion_video') !!}
                        </div>
                    </div>
                </section>

                <details class="ad-card ad-details" @if($errors->has('extra_line') || $errors->has('more_link')) open @endif>
                    <summary class="ad-card__head"><h2 class="ad-card__title">Old card fields</h2></summary>
                    <div class="ad-card__body">
                        <p class="ad-cell-sub">Only the old card layout used these. The current website doesn't show them.</p>
                        <div class="form-row">
                            <div class="form-group col-md-6 mb-md-0">
                                <label for="b-extra">Extra line</label>
                                <input id="b-extra" name="extra_line" type="text" maxlength="255" class="form-control{{ $err('extra_line') }}" value="{{ $v('extra_line') }}">
                                {!! $msg('extra_line') !!}
                            </div>
                            <div class="form-group col-md-6 mb-0">
                                <label for="b-more">“View more” link</label>
                                <input id="b-more" name="more_link" type="text" maxlength="2000" class="form-control{{ $err('more_link') }}" value="{{ $v('more_link') }}">
                                {!! $msg('more_link') !!}
                            </div>
                        </div>
                    </div>
                </details>
            </div>

            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="showing_status" value="1" id="b-shown" @if($shown) checked @endif>
                            <label class="form-check-label" for="b-shown"><strong>Show on the website</strong></label>
                        </div>
                        <p class="ad-cell-sub mb-3">Hidden cards stay out of the course lists. Enrolled students keep their access.</p>
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save' : 'Add course card' }}</button>
                    </div>
                </section>
                @if($editing)
                    <section class="ad-card">
                        <div class="ad-card__body">
                            <p class="ad-cell-sub mb-1">Course page</p>
                            <p class="mb-2"><a href="{{ $card->detailsUrl() }}" target="_blank" rel="noopener">/batch_details/{{ $card->batch_id }}</a></p>
                            <p class="ad-cell-sub mb-1">Batch</p>
                            <p class="mb-0"><a href="{{ url('/admin/batch_student?status=active&batch=' . $card->batch_id) }}">Enrolled students</a></p>
                        </div>
                    </section>
                @endif
            </aside>
        </div>
    </form>

    @if($editing)
        <form method="post" action="{{ url('/admin/batchPackage/delete/' . $card->id) }}" class="ad-danger-zone"
              data-confirm="Remove “{{ $card->title }}” from the list and the website? The record is kept." data-confirm-label="Remove">
            @csrf
            <button type="submit" class="btn btn-link text-danger px-0">Remove this course card</button>
        </form>
    @endif
@endsection

@section('admin_js')
<script>
(function () {
    // Fill the title from the batch name until it is typed by hand.
    var batch = document.querySelector('[data-batch-select]');
    var title = document.querySelector('[data-title-input]');
    var touched = title.value !== '';
    title.addEventListener('input', function () { touched = title.value !== ''; });
    batch.addEventListener('change', function () {
        if (touched || !batch.value) { return; }
        title.value = batch.options[batch.selectedIndex].text.replace(/ · #\d+.*$/, '');
    });

    var input = document.querySelector('[data-image-input]');
    var preview = document.querySelector('[data-image-preview]');
    input.addEventListener('change', function () {
        var f = input.files && input.files[0];
        if (!f) { return; }
        var r = new FileReader();
        r.onload = function (e) { preview.src = e.target.result; };
        r.readAsDataURL(f);
    });
})();
</script>
@endsection
