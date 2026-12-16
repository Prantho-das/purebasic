@extends('layouts.admin')
{{-- Admin → Website content → Mobile bar. Saves through App\Support\MobileNav; the bar is resources/views/inc/mobile-nav.blade.php. --}}
@section('content')
@include('admin.inc.cms-style')
@php
    $items = old('items') !== null ? array_map([\App\Support\MobileNav::class, 'item'], array_values((array) old('items'))) : $config['items'];
    $enabled = old('items') !== null ? (bool) old('enabled') : $config['enabled'];
@endphp
<style>
    .mn-layout { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 24px; align-items: start; }
    @media (max-width: 1199.98px) { .mn-layout { grid-template-columns: 1fr; } .mn-preview-col { order: -1; } }
    .mn-top { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
    .mn-top p { margin: 4px 0 0; color: var(--cms-muted); font-size: 13.5px; }
    .mn-item .cms-item-head { gap: 6px; }
    .mn-item-icon { width: 34px; height: 34px; border-radius: 10px; background: var(--cms-primary-soft); color: var(--cms-primary); display: inline-flex; align-items: center; justify-content: center; flex: 0 0 34px; }
    .mn-item.is-off .mn-item-icon { background: var(--cms-subtle); color: var(--cms-faint); }
    .mn-item.is-off .cms-item-head strong { color: var(--cms-muted); }
    .mn-item .cms-item-head strong small { display: block; font-weight: 400; color: var(--cms-muted); font-size: 12px; }
    .mn-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 16px; }
    .mn-grid .mn-wide { grid-column: 1 / -1; }
    @media (max-width: 575.98px) { .mn-grid { grid-template-columns: 1fr; } }
    .mn-grid .cms-field { margin: 0; }
    .mn-icon-pick { display: flex; gap: 8px; align-items: center; }
    .mn-icon-pick .mn-ico { width: 38px; height: 38px; flex: 0 0 38px; border: 1px solid var(--cms-border); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--cms-text-2); background: var(--cms-surface); }
    .mn-switch-inline { display: inline-flex; }

    .mn-preview { position: sticky; top: 84px; }
    .mn-phone { width: 300px; max-width: 100%; margin: 14px auto 0; height: 560px; border-radius: 40px; border: 10px solid #0B1F33; background: linear-gradient(180deg, #F2F9F8 0%, #fff 55%); position: relative; overflow: hidden; box-shadow: 0 20px 40px rgba(11, 31, 51, .2); }
    .mn-phone::before { content: ""; position: absolute; top: 8px; left: 50%; transform: translateX(-50%); width: 90px; height: 22px; border-radius: 20px; background: #0B1F33; }
    .mn-phone-page { position: absolute; inset: 46px 16px 0; }
    .mn-phone-page span { display: block; height: 12px; border-radius: 6px; background: #E3EAEF; margin-bottom: 12px; }
    .mn-phone-page span.big { height: 90px; border-radius: 14px; background: #DCEBEA; }
    .mn-phone-off { position: absolute; left: 12px; right: 12px; bottom: 18px; text-align: center; color: var(--cms-muted); font-size: 13px; background: #fff; border: 1px dashed var(--cms-border-strong); border-radius: 14px; padding: 14px; }
    .mn-bar { position: absolute; left: 8px; right: 8px; bottom: 10px; display: flex; padding: 5px; background: rgba(255, 255, 255, .96); border: 1px solid rgba(11, 31, 51, .08); border-radius: 20px; box-shadow: 0 10px 26px rgba(11, 31, 51, .16); }
    .mn-bar a { flex: 1 1 0; min-width: 0; display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 4px 1px; color: #5B6B7B; font-size: 10px; font-weight: 600; text-decoration: none; border-radius: 14px; }
    .mn-bar a .i { width: 42px; height: 26px; border-radius: 999px; display: flex; align-items: center; justify-content: center; }
    .mn-bar a .t { max-width: 100%; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
    .mn-bar a.cur { color: #0A6E6E; }
    .mn-bar a.cur .i { background: #E6F2F1; }
    .mn-who { display: inline-flex; padding: 3px; border-radius: 10px; background: var(--cms-subtle); border: 1px solid var(--cms-border); }
    .mn-who button { border: 0; background: none; padding: 5px 12px; border-radius: 7px; font-size: 13px; font-weight: 600; color: var(--cms-muted); cursor: pointer; }
    .mn-who button.active { background: var(--cms-surface); color: var(--cms-primary); box-shadow: 0 1px 2px rgba(16, 24, 40, .12); }
    .mn-who button:focus-visible { outline: 2px solid var(--cms-primary); outline-offset: 1px; }
    .mn-count { text-align: center; font-size: 12.5px; color: var(--cms-muted); margin-top: 10px; }
    .mn-count.warn { color: var(--cms-warning); font-weight: 600; }
</style>

<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Mobile bar', 'crumbs' => ['Mobile bar' => null],
        'subtitle' => 'The icon bar that floats at the bottom of the website on phones. Visitors and logged-in students can see different items.'])
        @slot('actions')
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-light"><i class="fas fa-external-link-alt"></i> View website</a>
        @endslot
    @endcomponent

    <form method="POST" action="{{ route('admin.mobile-nav.update') }}" id="mn-form" novalidate>
        @csrf
        <div class="mn-layout">
            <div>
                <div class="cms-card">
                    <div class="mn-top">
                        <div>
                            <h2 class="cms-card-title mb-0"><i class="fas fa-mobile-alt"></i> Show the bar on phones</h2>
                            <p>Appears on screens narrower than 768 px. It is never shown while a student is taking an exam.</p>
                        </div>
                        <input type="hidden" name="enabled" id="mn-enabled" value="{{ $enabled ? 1 : 0 }}">
                        <button type="button" class="cms-switch {{ $enabled ? 'on' : '' }}" id="mn-enabled-btn" role="switch" aria-checked="{{ $enabled ? 'true' : 'false' }}"><i></i><span>{{ $enabled ? 'On' : 'Off' }}</span></button>
                    </div>
                </div>

                <div id="mn-list">
                    @foreach ($items as $it)
                        @include('admin.mobile-nav._item', ['it' => $it])
                    @endforeach
                </div>
                <button type="button" class="cms-add" id="mn-add"><i class="fas fa-plus"></i> Add an item</button>
                <div class="cms-hint mt-2">Up to {{ \App\Support\MobileNav::MAX_VISIBLE }} items fit on a phone for each kind of visitor. Use <strong>Show to</strong> to give visitors and logged-in students different items.</div>

                <div class="cms-savebar mt-4">
                    <span class="cms-dirty"><i class="fas fa-circle" style="font-size:8px;vertical-align:middle"></i> You have unsaved changes</span>
                    <button type="submit" name="reset" value="1" class="btn btn-light" id="mn-reset">Restore standard items</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save bar</button>
                </div>
            </div>

            <div class="mn-preview-col">
                <div class="cms-card mn-preview">
                    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap:8px">
                        <h2 class="cms-card-title mb-0"><i class="fas fa-eye"></i> Preview</h2>
                        <div class="mn-who" role="group" aria-label="Preview as">
                            <button type="button" class="active" data-who="guest" aria-pressed="true">Visitor</button>
                            <button type="button" data-who="student" aria-pressed="false">Logged in</button>
                        </div>
                    </div>
                    <div class="mn-phone">
                        <div class="mn-phone-page"><span class="big"></span><span style="width:70%"></span><span></span><span style="width:85%"></span><span class="big"></span><span style="width:60%"></span></div>
                        <div class="mn-bar" id="mn-bar"></div>
                        <div class="mn-phone-off" id="mn-off" hidden>The bar is switched off.</div>
                    </div>
                    <div class="mn-count" id="mn-count" role="status"></div>
                </div>
            </div>
        </div>
    </form>

    <template id="mn-tpl">@include('admin.mobile-nav._item', ['it' => \App\Support\MobileNav::item(['label' => '', 'dest' => 'home', 'icon' => 'home'])])</template>
</div>

<script>
(function () {
    var ICONS = @json(array_map(function ($i) { return $i[1]; }, $icons));
    var DEST_ICON = @json(array_map(function ($d) { return $d[3]; }, $destinations));
    var MAX_VISIBLE = {{ \App\Support\MobileNav::MAX_VISIBLE }}, MAX_ITEMS = {{ \App\Support\MobileNav::MAX_ITEMS }};
    var form = document.getElementById('mn-form'), list = document.getElementById('mn-list'), tpl = document.getElementById('mn-tpl');
    var bar = document.getElementById('mn-bar'), off = document.getElementById('mn-off'), count = document.getElementById('mn-count');
    var savebar = form.querySelector('.cms-savebar'), who = 'guest';

    function svg(key, size) {
        return '<svg viewBox="0 0 24 24" width="' + size + '" height="' + size + '" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (ICONS[key] || '') + '</svg>';
    }
    function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
    function val(row, f) { var el = row.querySelector('[data-f="' + f + '"]:not([type=hidden])'); return el ? (el.type === 'checkbox' ? el.checked : el.value.trim()) : ''; }
    function rows() { return Array.prototype.slice.call(list.querySelectorAll('.mn-item')); }
    function dirty() { savebar.classList.add('dirty'); }

    // names follow the order on screen, so moving a row moves it in the saved bar
    function renumber() {
        rows().forEach(function (row, i) {
            row.querySelectorAll('[data-f]').forEach(function (el) { el.name = 'items[' + i + '][' + el.dataset.f + ']'; });
            row.querySelector('.cms-item-num').textContent = '#' + (i + 1);
            row.querySelector('[data-move="up"]').disabled = i === 0;
            row.querySelector('[data-move="down"]').disabled = i === rows().length - 1;
        });
        document.getElementById('mn-add').disabled = rows().length >= MAX_ITEMS;
    }

    function syncRow(row) {
        var dest = val(row, 'dest'), on = val(row, 'active');
        row.querySelector('.mn-url-field').hidden = dest !== 'custom';
        row.classList.toggle('is-off', !on);
        row.querySelector('[data-ico="icon"]').innerHTML = svg(val(row, 'icon'), 20);
        row.querySelector('[data-ico="icon_in"]').innerHTML = svg(val(row, 'icon_in') || val(row, 'icon'), 20);
        row.querySelector('.mn-item-icon').innerHTML = svg(val(row, 'icon'), 18);
        var label = val(row, 'label') || 'New item', inLabel = val(row, 'label_in');
        row.querySelector('.mn-item-title').textContent = label + (inLabel && inLabel !== label ? ' → ' + inLabel : '');
        var sel = row.querySelector('[data-f="dest"]'), show = row.querySelector('[data-f="show"]');
        row.querySelector('.mn-item-sub').textContent = sel.options[sel.selectedIndex].text + ' · ' + show.options[show.selectedIndex].text + (on ? '' : ' · Off');
    }

    function preview() {
        var enabled = document.getElementById('mn-enabled').value === '1', seen = [];
        rows().forEach(function (row) {
            var show = val(row, 'show'), label = val(row, 'label');
            if (!val(row, 'active') || !label) return;
            if (show !== 'all' && show !== who) return;
            if (val(row, 'dest') === 'custom' && !val(row, 'url')) return;
            var inn = who === 'student';
            seen.push({ label: (inn && val(row, 'label_in')) || label, icon: (inn && val(row, 'icon_in')) || val(row, 'icon') });
        });
        var shown = seen.slice(0, MAX_VISIBLE);
        bar.innerHTML = shown.map(function (s, i) {
            return '<a href="#" tabindex="-1" class="' + (i === 0 ? 'cur' : '') + '"><span class="i">' + svg(s.icon, 20) + '</span><span class="t">' + esc(s.label) + '</span></a>';
        }).join('');
        bar.hidden = !enabled || !shown.length;
        off.hidden = enabled && shown.length;
        off.textContent = enabled ? 'No items for this visitor.' : 'The bar is switched off.';
        var whoText = who === 'student' ? 'Logged-in students' : 'Visitors';
        count.className = 'mn-count' + (seen.length > MAX_VISIBLE ? ' warn' : '');
        count.textContent = seen.length > MAX_VISIBLE
            ? whoText + ' would see ' + seen.length + ' items; only ' + MAX_VISIBLE + ' fit. Saving is refused until you switch some off.'
            : whoText + ' see ' + seen.length + ' of ' + MAX_VISIBLE + ' places.';
    }

    function refresh(row) { if (row) syncRow(row); renumber(); preview(); }

    list.addEventListener('input', function (e) { var row = e.target.closest('.mn-item'); if (row) { refresh(row); dirty(); } });
    list.addEventListener('change', function (e) {
        var row = e.target.closest('.mn-item'); if (!row) return;
        // picking a destination suggests its usual icon while the icon is still the old destination's
        if (e.target.dataset.f === 'dest') {
            var icon = row.querySelector('[data-f="icon"]'), prev = row.dataset.dest;
            if (!prev || icon.value === DEST_ICON[prev]) icon.value = DEST_ICON[e.target.value];
            row.dataset.dest = e.target.value;
        }
        refresh(row); dirty();
    });
    list.addEventListener('click', function (e) {
        var btn = e.target.closest('button'); if (!btn) return;
        var row = btn.closest('.mn-item');
        if (btn.dataset.move === 'up' && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
        else if (btn.dataset.move === 'down' && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
        else if (btn.dataset.remove !== undefined) row.remove();
        else return;
        refresh(); dirty();
        if (btn.dataset.move && document.body.contains(btn) && !btn.disabled) btn.focus();
    });
    document.getElementById('mn-add').addEventListener('click', function () {
        if (rows().length >= MAX_ITEMS) return;
        list.appendChild(tpl.content.cloneNode(true));
        var row = list.lastElementChild;
        row.dataset.dest = 'home';
        refresh(row); dirty();
        row.querySelector('[data-f="label"]').focus();
    });
    document.getElementById('mn-enabled-btn').addEventListener('click', function () {
        var input = document.getElementById('mn-enabled'), on = input.value !== '1';
        input.value = on ? '1' : '0';
        this.classList.toggle('on', on); this.setAttribute('aria-checked', on ? 'true' : 'false');
        this.querySelector('span').textContent = on ? 'On' : 'Off';
        preview(); dirty();
    });
    document.querySelectorAll('[data-who]').forEach(function (b) {
        b.addEventListener('click', function () {
            who = b.dataset.who;
            document.querySelectorAll('[data-who]').forEach(function (x) { x.classList.toggle('active', x === b); x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
            preview();
        });
    });
    document.getElementById('mn-reset').addEventListener('click', function (e) {
        if (!confirm('Replace the bar with the standard five items (Home, Courses, Exams, Lectures, Login/Dashboard)?')) e.preventDefault();
    });
    form.addEventListener('submit', function () { savebar.classList.remove('dirty'); window.onbeforeunload = null; });
    window.addEventListener('beforeunload', function (e) { if (savebar.classList.contains('dirty')) { e.preventDefault(); e.returnValue = ''; } });

    rows().forEach(function (row) { row.dataset.dest = val(row, 'dest'); syncRow(row); });
    renumber(); preview();
})();
</script>
@endsection
