@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
@php
    $type      = $section->section_type;
    $info      = $section->type_info;
    $data      = is_array($section->dynamic_data) ? array_values($section->dynamic_data) : [];
    $hasEditor = view()->exists('admin.sections.items.' . $type);
    $itemName  = $info['item'];
    $plural    = \Illuminate\Support\Str::plural($itemName);
    $tips = [
        'hero_slider'   => 'Each slide has a headline, an optional red badge, a button and course cards (4 look best). Cards can link to a course or to any page.',
        'static_design' => 'Only the first 3 counters appear on the homepage. The section subtitle and button link are set in Settings.',
        'books'         => 'Books are shown in the order below. The section’s “See details” button uses the link set in Settings.',
        'testimonial'   => 'Pick reviews that students have already submitted. Add a photo to make the review stand out.',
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
        <div class="cms-help"><i class="fas fa-info-circle"></i>{{ $tips[$type] ?? $info['hint'] }} Use <i class="fas fa-arrow-up mx-0"></i><i class="fas fa-arrow-down"></i> to change the order.</div>

        <form id="content-form" action="{{ route('admin.sections.save-data', $section->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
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

        form.querySelectorAll('.cms-hero-slide').forEach(function (slide, s) {
            slide.querySelectorAll('.cms-hero-card').forEach(function (card, c) {
                card.querySelectorAll('[data-name]').forEach(function (el) {
                    el.name = el.dataset.name.replace('__S__', s).replace('__C__', c);
                });
                var isCourse = card.querySelector('.cms-card-type').value === 'course';
                card.querySelector('.when-course').style.display = isCourse ? '' : 'none';
                card.querySelector('.when-custom').style.display = isCourse ? 'none' : '';
            });
        });
    }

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
    form.addEventListener('input', markDirty);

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
})();
</script>
@endsection
