@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
@if ($section->section_type === 'hero_slider')
<style>
    /* Hero slider editor */
    .hero-main { display: flex; gap: 16px; align-items: flex-start; justify-content: space-between; margin-bottom: 16px; }
    .hero-main-title { font-size: 17px; font-weight: 700; color: var(--cms-text); }
    .hero-main-sub { color: var(--cms-text-2, #344054); margin-top: 2px; max-width: 760px; }

    .cms-hero-slide > .cms-item-head .hero-toggle i { transition: transform .15s; }
    .cms-hero-slide.is-collapsed > .cms-item-head { border-bottom: 0; }
    .cms-hero-slide.is-collapsed > .cms-item-head .hero-toggle i { transform: rotate(-90deg); }
    .cms-hero-slide.is-collapsed > .cms-item-body { display: none; }
    .hero-summary { font-weight: 400; color: var(--cms-muted); margin-left: 4px; }
    .cms-hero-slide > .cms-item-head strong { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    .hero-cards-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin: 8px 0 10px; padding-top: 14px; border-top: 1px solid var(--cms-border); }
    .hero-cards-head .cms-subtitle { border: 0; padding: 0; margin: 0; }
    .hero-badge-hint.is-warn { color: var(--cms-warning); }
    .hero-card-count { font-size: 12.5px; color: var(--cms-muted); }
    .hero-card-count.is-over { color: var(--cms-warning); font-weight: 600; }

    /* Cards side by side, two per row */
    .hero-card-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 12px; }
    .hero-card-grid.is-empty { display: block; }
    .hero-card-grid > .cms-item { margin-bottom: 0; }
    .hero-card-grid .cms-item-body { padding: 12px; }
    .hero-type span { padding: 6px 12px; font-size: 13px; }
    .hero-card-image .cms-image-preview { flex-basis: 52px; height: 52px; font-size: 16px; }
    .hero-card-image .cms-image-preview img { width: 100%; height: 100%; object-fit: contain; }
    .hero-card-image input[type=file] { max-width: 100%; font-size: 12.5px; }
    @media (max-width: 767px) { .hero-card-grid { grid-template-columns: 1fr; } }

    /* Preview, styled like the slide on the website */
    .hero-preview-wrap { position: sticky; top: 16px; }
    .hero-preview { position: relative; padding: 26px 14px 14px; border-radius: 14px; border: 1px solid #9fd8dc; background: linear-gradient(160deg, #dff4f5, #c3e8ea); text-align: center; margin-top: 10px; }
    .hp-badge { position: absolute; top: -11px; left: 50%; transform: translateX(-50%); max-width: 90%; background: #e5261f; color: #fff; font-size: 12px; font-weight: 600; padding: 3px 12px; border-radius: 20px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .hp-title { font-weight: 700; font-size: 14px; color: #0e2a47; margin-bottom: 12px; line-height: 1.35; }
    .hp-title em { color: var(--cms-faint); font-weight: 500; }
    .hp-cards { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .hp-card { background: rgba(255, 255, 255, .55); border: 1px solid rgba(255, 255, 255, .9); border-radius: 8px; padding: 8px 6px; font-size: 11.5px; color: #0e2a47; display: flex; flex-direction: column; align-items: center; gap: 4px; line-height: 1.3; }
    .hp-card img { width: 26px; height: 26px; object-fit: contain; }
    .hp-none { grid-column: 1 / -1; font-size: 12px; color: var(--cms-muted); padding: 12px 0; }
    .hp-link { margin-top: 12px; font-size: 12.5px; font-weight: 600; color: #0a8a3a; }
    @media (max-width: 1199px) { .hero-preview-wrap { position: static; max-width: 420px; margin-top: 8px; } }
</style>
@endif
@php
    $type      = $section->section_type;
    $info      = $section->type_info;
    $data      = $section->items;
    $hasEditor = view()->exists('admin.sections.items.' . $type);
    $itemName  = $info['item'];
    $plural    = \Illuminate\Support\Str::plural($itemName);
    $tips = [
        'hero_slider'   => 'The slides take turns on the right side of the hero. Each slide has a headline, an optional red badge, up to 4 cards and a link at the bottom. The preview updates as you type.',
        'static_design' => 'Only the first 3 counters appear on the homepage. The section subtitle and button link are set in Settings.',
        'books'         => 'Books are shown in the order below. The section’s “See details” button uses the link set in Settings.',
        'testimonial'   => 'Pick reviews that students have already submitted. Add a photo to make the review stand out.',
        'hero_intro'    => 'Numbers are shown under the buttons. Pick “counted” to show a live count instead of a typed number.',
        'batch_finder'  => 'Each track becomes a tab (and a row in the hero’s track card). Tick the course categories it holds and set their order with the arrows beside them.',
        'features'      => 'Each feature is a small card with an icon, a name and one line of text.',
        'cta_band'      => 'Up to 2 buttons look best.',
        'steps'         => 'Steps are numbered automatically, in the order below.',
        'contact'       => 'Rows are shown top to bottom. Add a link to make a row clickable (phone: tel:+880…, WhatsApp: https://wa.me/880…).',
    ];
@endphp
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => $section->title, 'crumbs' => ['Homepage Sections' => route('admin.sections.index'), $section->title => null]])
        @slot('meta')
            <div class="cms-section-meta mt-2">
                <span class="cms-badge cms-badge-type"><i class="fas {{ $info['icon'] }}"></i> {{ $info['label'] }}</span>
                @if ($section->is_active)
                    <span class="cms-badge cms-badge-live"><i class="fas fa-circle"></i> Visible on homepage</span>
                @else
                    <span class="cms-badge cms-badge-hidden"><i class="fas fa-circle"></i> Hidden from homepage</span>
                @endif
            </div>
        @endslot
        @slot('actions')
            <a href="{{ route('admin.sections.edit', $section->id) }}" class="btn btn-light"><i class="fas fa-sliders-h"></i> Settings</a>
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-light"><i class="fas fa-external-link-alt"></i> View homepage</a>
        @endslot
    @endcomponent

    @if (!$hasEditor)
        <div class="cms-card text-center text-muted py-5">
            This section type (“{{ $type }}”) has no editable content.
            <div class="mt-3"><a href="{{ route('admin.sections.edit', $section->id) }}" class="btn btn-primary">Open settings</a></div>
        </div>
    @else
        @if ($type === 'hero_slider')
            {{-- The left side of the hero comes from the section settings, so show it here with a link to change it. --}}
            <div class="cms-card hero-main">
                <div class="hero-main-text">
                    <div class="cms-label mb-1">Main heading <span class="cms-hint d-inline">(left side of the hero, same on every slide)</span></div>
                    <div class="hero-main-title">{{ $section->title ?: 'No heading yet' }}</div>
                    <div class="hero-main-sub">{{ $section->subtitle ?: 'No text under the heading yet.' }}</div>
                    <div class="cms-hint mt-1"><i class="fas fa-link"></i> “Find courses” button opens: <strong>{{ $section->primary_link ?: 'All courses page (default)' }}</strong></div>
                </div>
                <a href="{{ route('admin.sections.edit', $section->id) }}" class="btn btn-light flex-shrink-0"><i class="fas fa-pen"></i> Edit heading</a>
            </div>
            <datalist id="hero-links">
                @foreach ($linkOptions as $opt)
                    <option value="{{ $opt['url'] }}">{{ $opt['label'] }}</option>
                @endforeach
            </datalist>
        @endif

        @if ($type === 'locations')
            @php $fromList = \App\Location::where('status', 'active')->where('is_homepage', 1)->orderBy('id')->pluck('name'); @endphp
            <div class="cms-alert cms-alert-info">
                <i class="fas fa-map-marker-alt" aria-hidden="true"></i>
                <div>
                    @if ($fromList->isEmpty())
                        No branch from <a href="{{ route('admin.locations.index') }}"><strong>Website → Locations</strong></a> is shown yet: tick <em>Homepage</em> on an active location to list it here.
                    @else
                        Listed first, from <a href="{{ route('admin.locations.index') }}"><strong>Website → Locations</strong></a>: {{ $fromList->implode(', ') }}.
                    @endif
                    The branches below are extra entries kept in this section; a name already in Locations is shown once.
                </div>
            </div>
        @endif
        @if ($type === 'batch_category' && isset($batch_categories) && $batch_categories->isEmpty())
            <div class="cms-alert cms-alert-warning" role="alert">
                <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                <div>
                    <strong>No course categories exist yet</strong>, so there is nothing to choose below.
                    Create them first in <a href="{{ route('admin.batch-categories.index') }}"><strong>Courses → Categories</strong></a>,
                    then come back and add them to this section.
                    <div class="mt-2"><a href="{{ route('admin.batch-categories.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Create a category</a></div>
                </div>
            </div>
        @endif
        <div class="cms-help"><i class="fas fa-info-circle"></i>{{ $tips[$type] ?? $info['hint'] }} Use <i class="fas fa-arrow-up mx-0"></i><i class="fas fa-arrow-down"></i> to change the order.</div>

        <form id="content-form" action="{{ route('admin.sections.save-data', $section->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if (view()->exists('admin.sections.settings.' . $type))
                @include('admin.sections.settings.' . $type, ['settings' => $section->settings])
            @endif
            <div class="cms-repeater" data-template="tpl-item">
                <div class="cms-list" data-empty="No {{ $plural }} yet. Click “Add {{ $itemName }}” below to add the first one.">
                    @foreach ($data as $item)
                        @include('admin.sections.items.' . $type, ['item' => (array) $item])
                    @endforeach
                </div>
                <button type="button" class="cms-add"><i class="fas fa-plus"></i> Add {{ $itemName }}</button>
            </div>

            <div class="cms-savebar">
                <span class="cms-dirty"><i class="fas fa-circle" style="font-size:8px;vertical-align:middle"></i> You have unsaved changes</span>
                <a href="{{ route('admin.sections.index') }}" class="btn btn-light">Back to sections</a>
                <button type="submit" class="btn btn-primary" id="save-btn"><i class="fas fa-save"></i> Save {{ $plural }}</button>
            </div>
        </form>

        {{-- Blank copies used by the "Add" buttons --}}
        <template id="tpl-item">@include('admin.sections.items.' . $type, ['item' => []])</template>
        @if ($type === 'hero_slider')
            <template id="tpl-hero-card">@include('admin.sections.items.hero_card', ['card' => []])</template>
        @endif
    @endif
</div>

<script>
(function () {
    var form = document.getElementById('content-form');
    if (!form) return;
    var savebar = form.querySelector('.cms-savebar');
    var dirty = false;

    function markDirty() { dirty = true; savebar.classList.add('dirty'); }

    function childItems(list) {
        return Array.prototype.filter.call(list.children, function (el) { return el.classList.contains('cms-item'); });
    }

    // Numbers, arrow states, empty messages, hero field names and card type toggles.
    function refresh() {
        form.querySelectorAll('.cms-list').forEach(function (list) {
            var items = childItems(list);
            list.classList.toggle('is-empty', items.length === 0);
            items.forEach(function (item, i) {
                var head = item.querySelector(':scope > .cms-item-head');
                if (!head) return;
                head.querySelector('.cms-item-num').textContent = '#' + (i + 1);
                head.querySelector('.cms-up').disabled = i === 0;
                head.querySelector('.cms-down').disabled = i === items.length - 1;
            });
        });

        // Fields inside a repeatable row that need the row's number in their name (e.g. track_categories[2][]).
        var top = form.querySelector('.cms-repeater > .cms-list');
        if (top) childItems(top).forEach(function (item, i) {
            item.querySelectorAll('[data-name*="__I__"]').forEach(function (el) {
                el.name = el.dataset.name.replace('__I__', i);
            });
        });

        // Batch finder: ticked categories stay on top, in order; only they can be moved. The form sends them in this order.
        form.querySelectorAll('.cms-checks--ordered').forEach(function (box) {
            var rows = Array.prototype.slice.call(box.children);
            var isOn = function (row) { return row.querySelector('input').checked; };
            var on = rows.filter(isOn);
            var focused = box.contains(document.activeElement) ? document.activeElement : null;
            on.concat(rows.filter(function (r) { return !isOn(r); })).forEach(function (row, i) {
                if (box.children[i] !== row) box.insertBefore(row, box.children[i]);
                row.classList.toggle('is-on', i < on.length);
                row.querySelector('.cms-cat-up').disabled = i === 0;
                row.querySelector('.cms-cat-down').disabled = i >= on.length - 1;
            });
            if (focused && document.activeElement !== focused) focused.focus();
        });

        form.querySelectorAll('.cms-hero-slide').forEach(function (slide, s) {
            slide.querySelectorAll('.cms-hero-card').forEach(function (card, c) {
                card.querySelectorAll('[data-name]').forEach(function (el) {
                    el.name = el.dataset.name.replace('__S__', s).replace('__C__', c);
                });
                var isCourse = cardType(card) === 'course';
                card.querySelector('.when-course').style.display = isCourse ? '' : 'none';
                card.querySelector('.when-custom').style.display = isCourse ? 'none' : '';
            });
            heroPreview(slide);
        });
    }

    // ---- Hero slider helpers ----
    var DEFAULT_ICON = @json(asset('assets/images/home/s.jpeg'));
    var BADGE_FITS = 15; // longer badges wrap onto two lines on phones

    function cardType(card) {
        var checked = card.querySelector('.cms-card-type:checked');
        return checked ? checked.value : 'course';
    }

    function cardName(card) {
        if (cardType(card) === 'course') {
            var sel = card.querySelector('.hero-in-course');
            return sel && sel.value ? sel.options[sel.selectedIndex].text : '';
        }
        return card.querySelector('.hero-in-custom').value.trim();
    }

    function esc(text) {
        var d = document.createElement('div');
        d.textContent = text;
        return d.innerHTML;
    }

    // Draws the small preview and the one-line summary in the slide header.
    function heroPreview(slide) {
        var title = slide.querySelector('.hero-in-title').value.trim();
        var badge = slide.querySelector('.hero-in-badge').value.trim();
        var btn = slide.querySelector('.hero-in-btn').value.trim() || 'Click To Enroll';
        var cards = slide.querySelectorAll('.cms-hero-card');
        var filled = 0;
        var html = '';

        cards.forEach(function (card) {
            var name = cardName(card);
            if (!name) return; // empty cards are skipped when saving
            filled++;
            var img = card.querySelector('.cms-image-preview img');
            html += '<div class="hp-card"><img src="' + (img ? img.src : DEFAULT_ICON) + '" alt=""><span>' + esc(name) + '</span></div>';
        });

        var p = slide.querySelector('.hero-preview');
        var badgeEl = p.querySelector('.hp-badge');
        badgeEl.textContent = badge;
        badgeEl.style.display = badge ? '' : 'none';
        p.querySelector('.hp-title').innerHTML = title ? esc(title) : '<em>Headline goes here</em>';
        p.querySelector('.hp-cards').innerHTML = html || '<div class="hp-none">Choose a course for a card to see it here.</div>';
        p.querySelector('.hp-link').innerHTML = esc(btn) + ' <i class="fas fa-arrow-right"></i>';

        var hint = slide.querySelector('.hero-badge-hint');
        var tooLong = badge.length > BADGE_FITS;
        hint.textContent = tooLong ? badge.length + ' characters: this may wrap onto two lines on phones.' : 'Short text fits best on phones.';
        hint.classList.toggle('is-warn', tooLong);

        var count = slide.querySelector('.hero-card-count');
        count.textContent = filled + (filled === 1 ? ' card' : ' cards') + (filled > 4 ? ': only 4 fit neatly, consider removing some' : ' of 4');
        count.classList.toggle('is-over', filled > 4);

        var summary = [title || 'Untitled'];
        if (badge) summary.push(badge);
        summary.push(filled + (filled === 1 ? ' card' : ' cards'));
        slide.querySelector('.hero-summary').textContent = '· ' + summary.join(' · ');
    }

    function setCollapsed(slide, collapsed) {
        slide.classList.toggle('is-collapsed', collapsed);
        slide.querySelector('.hero-toggle').setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    }

    form.addEventListener('click', function (e) {
        var toggle = e.target.closest('.hero-toggle');
        if (toggle) {
            var slide = toggle.closest('.cms-hero-slide');
            setCollapsed(slide, !slide.classList.contains('is-collapsed'));
        }
    });

    // A required field inside a collapsed slide can't be shown by the browser, so open that slide first.
    form.addEventListener('invalid', function (e) {
        var slide = e.target.closest('.cms-hero-slide.is-collapsed');
        if (slide) setCollapsed(slide, false);
    }, true);

    function addItem(repeater) {
        var tpl = document.getElementById(repeater.dataset.template);
        var node = tpl.content.firstElementChild.cloneNode(true);
        repeater.querySelector(':scope > .cms-list').appendChild(node);
        node.querySelectorAll('.cms-repeater[data-prefill]').forEach(function (inner) {
            for (var i = 0; i < parseInt(inner.dataset.prefill, 10); i++) addItem(inner);
        });
        return node;
    }

    form.addEventListener('click', function (e) {
        var add = e.target.closest('.cms-add');
        if (add) {
            var node = addItem(add.closest('.cms-repeater'));
            refresh(); markDirty();
            node.scrollIntoView({ behavior: 'smooth', block: 'center' });
            var first = node.querySelector('select, input[type=text], input[type=url], textarea');
            if (first) first.focus({ preventScroll: true });
            return;
        }

        var move = e.target.closest('.cms-cat-up, .cms-cat-down');
        if (move) {
            var row = move.closest('.cms-check-row'), up = move.classList.contains('cms-cat-up');
            if (up) row.parentNode.insertBefore(row, row.previousElementSibling);
            else row.parentNode.insertBefore(row.nextElementSibling, row);
            refresh(); markDirty();
            (move.disabled ? row.querySelector(up ? '.cms-cat-down' : '.cms-cat-up') : move).focus();
            return;
        }

        var btn = e.target.closest('.cms-up, .cms-down, .cms-remove');
        if (!btn) return;
        var item = btn.closest('.cms-item');

        if (btn.classList.contains('cms-remove')) {
            if (!confirm('Remove this item? It will disappear from the website when you save.')) return;
            item.remove();
        } else if (btn.classList.contains('cms-up') && item.previousElementSibling) {
            item.parentNode.insertBefore(item, item.previousElementSibling);
        } else if (btn.classList.contains('cms-down') && item.nextElementSibling) {
            item.parentNode.insertBefore(item.nextElementSibling, item);
        }
        refresh(); markDirty();
    });

    form.addEventListener('change', function (e) {
        if (e.target.classList.contains('cms-file') && e.target.files && e.target.files[0]) {
            var box = e.target.closest('.cms-image').querySelector('.cms-image-preview');
            box.innerHTML = '<img alt="" src="' + URL.createObjectURL(e.target.files[0]) + '">';
        }
        refresh(); markDirty();
    });
    form.addEventListener('input', function (e) {
        markDirty();
        var slide = e.target.closest('.cms-hero-slide');
        if (slide) heroPreview(slide);
    });

    form.addEventListener('submit', function () {
        refresh();
        dirty = false;
        var btn = document.getElementById('save-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';
    });

    window.addEventListener('beforeunload', function (e) {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });

    refresh();

    // With several slides, open only the first one so the page stays short.
    form.querySelectorAll('.cms-hero-slide').forEach(function (slide, i) {
        if (i > 0) setCollapsed(slide, true);
    });
})();
</script>
@endsection
