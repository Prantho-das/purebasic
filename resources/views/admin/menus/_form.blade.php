{{-- Shared by create/edit. Needs $menu, $parents, $locations, $batches, $batchCategories, $classes, $books. --}}
@php
    $isNew    = !$menu->exists;
    $linkType = old('link_type', $menu->link_type ?: 'custom');
    $model    = old('model_name', $menu->model_name);
    $pages = [
        'Batch'         => ['label' => 'Batch package',   'field' => 'batch_id',          'items' => $batches,         'ok' => true],
        'BatchCategory' => ['label' => 'Course category', 'field' => 'batch_category_id', 'items' => $batchCategories, 'ok' => true],
        'Class'         => ['label' => 'Class',           'field' => 'class_id',          'items' => $classes,         'ok' => false],
        'Book'          => ['label' => 'Book',            'field' => 'book_id',           'items' => $books,           'ok' => false],
    ];
    // only offered when this item already links to one (see MenuController::formData)
    $pages = array_filter($pages, function ($p) { return $p['items'] !== null; });
    $err = function ($f) use ($errors) { return $errors->has($f) ? 'is-invalid' : ''; };
@endphp
<div class="row">
    <div class="col-lg-8">
        <div class="cms-card">
            <h2 class="cms-card-title"><i class="fas fa-tag"></i> Label</h2>
            <p class="cms-card-desc">The text visitors click on.</p>
            <div class="row">
                <div class="col-md-7 cms-field">
                    <label for="name">Name <span class="cms-req">*</span></label>
                    <input type="text" id="name" name="name" class="form-control {{ $err('name') }}" value="{{ old('name', $menu->name) }}" placeholder="e.g. Courses" required maxlength="255" autofocus>
                    @if ($errors->has('name'))<div class="cms-error">{{ $errors->first('name') }}</div>@endif
                </div>
                <div class="col-md-5 cms-field">
                    <label for="slug">Slug <span class="cms-req">*</span></label>
                    <input type="text" id="slug" name="slug" class="form-control {{ $err('slug') }}" value="{{ old('slug', $menu->slug) }}" placeholder="courses" required
                        data-auto="{{ $isNew && !old('slug') ? '1' : '0' }}" pattern="[a-z0-9\-]+" title="Lowercase letters, numbers and dashes only">
                    @if ($errors->has('slug'))<div class="cms-error">{{ $errors->first('slug') }}</div>@else<div class="cms-hint">A unique ID. Filled in from the name or the page you choose.</div>@endif
                </div>
            </div>
        </div>

        <div class="cms-card">
            <h2 class="cms-card-title"><i class="fas fa-link"></i> Link</h2>
            <p class="cms-card-desc">Where the menu item takes the visitor.</p>
            <div class="cms-field">
                <div class="cms-segmented" role="radiogroup" aria-label="Link type">
                    <label><input type="radio" name="link_type" value="custom" {{ $linkType === 'custom' ? 'checked' : '' }}><span><i class="fas fa-link"></i> Web address</span></label>
                    <label><input type="radio" name="link_type" value="model" {{ $linkType === 'model' ? 'checked' : '' }}><span><i class="fas fa-file-alt"></i> Page on this site</span></label>
                </div>
            </div>

            <div data-when="custom" class="cms-field mb-0">
                <label for="custom_url">Web address</label>
                <input type="text" id="custom_url" name="custom_url" class="form-control {{ $err('custom_url') }}" value="{{ old('custom_url', $menu->custom_url) }}" placeholder="https://… or /about-us">
                @if ($errors->has('custom_url'))<div class="cms-error">{{ $errors->first('custom_url') }}</div>@else<div class="cms-hint">Pick a page below, or type a full address for another website.</div>@endif

                {{-- Every page on the site, grouped, so the address can be picked instead of typed --}}
                <div class="url-picker" id="url-picker">
                    <div class="url-picker-head">
                        <span class="url-picker-title"><i class="fas fa-sitemap"></i> Choose a page on this site</span>
                        <div class="cms-search">
                            <i class="fas fa-search" aria-hidden="true"></i>
                            <input type="search" id="url-search" class="form-control form-control-sm" placeholder="Search pages…" aria-label="Search pages" autocomplete="off">
                        </div>
                    </div>
                    <div class="url-picker-body">
                        @foreach ($sitePages as $group)
                            <details class="url-group" data-group="{{ $group['key'] }}" {{ $group['open'] ? 'open' : '' }}>
                                <summary>
                                    <i class="fas {{ $group['icon'] }}" aria-hidden="true"></i>
                                    <span class="url-group-label">{{ $group['label'] }}</span>
                                    <span class="url-group-count">{{ count($group['items']) }}</span>
                                </summary>
                                @if (!empty($group['hint']))<div class="url-group-hint">{{ $group['hint'] }}</div>@endif
                                @if (count($group['items']))
                                    <ul>
                                        @foreach ($group['items'] as $page)
                                            <li>
                                                <button type="button" class="url-item" data-url="{{ $page['url'] }}" data-label="{{ $page['label'] }}" aria-pressed="false">
                                                    <span class="url-item-label">{{ $page['label'] }}</span>
                                                    @if (!empty($page['note']))<span class="cms-badge cms-badge-hidden">{{ $page['note'] }}</span>@endif
                                                    <code class="url-item-path">{{ $page['url'] }}</code>
                                                    <i class="fas fa-check url-item-check" aria-hidden="true"></i>
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <div class="url-group-empty">{{ $group['empty'] ?? 'Nothing here yet.' }}</div>
                                @endif
                            </details>
                        @endforeach
                        <div class="url-noresults" hidden>No pages match your search.</div>
                    </div>
                </div>
            </div>

            <div data-when="model">
                <div class="row">
                    <div class="col-md-5 cms-field mb-md-0">
                        <label for="model_name">Page type</label>
                        <select id="model_name" name="model_name" class="form-control {{ $err('model_name') }}">
                            <option value="">— Choose —</option>
                            @foreach ($pages as $key => $page)
                                <option value="{{ $key }}" {{ $model === $key ? 'selected' : '' }}>{{ $page['label'] }}{{ $page['ok'] ? '' : ' (no page yet)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-7 cms-field mb-0">
                        @foreach ($pages as $key => $page)
                            <div data-model="{{ $key }}" style="display:none">
                                <label for="pick-{{ $key }}">{{ $page['label'] }}</label>
                                <select id="pick-{{ $key }}" data-field="{{ $page['field'] }}" class="form-control {{ $err($page['field']) }}">
                                    <option value="">— Choose a {{ strtolower($page['label']) }} —</option>
                                    @foreach ($page['items'] as $id => $label)
                                        <option value="{{ $id }}" {{ old($page['field'], $menu->{$page['field']}) == $id ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @if ($errors->has($page['field']))<div class="cms-error">{{ $errors->first($page['field']) }}</div>@endif
                                @unless ($page['ok'])<div class="cms-hint" style="color:var(--cms-warning)">{{ $page['label'] }} pages don’t exist on the website yet, so this link goes nowhere (#).</div>@endunless
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="cms-card">
            <h2 class="cms-card-title"><i class="fas fa-map-signs"></i> Placement</h2>
            <div class="cms-field">
                <label for="menu_type">Show in <span class="cms-req">*</span></label>
                <select id="menu_type" name="menu_type" class="form-control {{ $err('menu_type') }}" required>
                    @foreach ($locations as $key => $loc)
                        <option value="{{ $key }}" data-hint="{{ $loc['hint'] }}" {{ old('menu_type', $menu->menu_type) === $key ? 'selected' : '' }}>{{ $loc['label'] }}</option>
                    @endforeach
                </select>
                <div class="cms-hint" id="menu-type-hint"></div>
            </div>
            <div class="cms-field">
                <label for="parent_id">Parent item</label>
                <select id="parent_id" name="parent_id" class="form-control {{ $err('parent_id') }}">
                    <option value="">None — top-level item</option>
                    @foreach ($parents->groupBy('menu_type') as $type => $group)
                        <optgroup label="{{ $locations[$type]['label'] ?? ucfirst($type) }}">
                            @foreach ($group as $p)
                                <option value="{{ $p->id }}" {{ old('parent_id', $menu->parent_id) == $p->id ? 'selected' : '' }}>{{ $p->parent_id ? '— ' : '' }}{{ $p->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <div class="cms-hint">Choose a parent to show this item inside its dropdown.</div>
            </div>
            <div class="cms-field">
                <label for="sort_order">Position <span class="cms-req">*</span></label>
                <input type="number" id="sort_order" name="sort_order" min="0" class="form-control {{ $err('sort_order') }}" style="max-width:120px" value="{{ old('sort_order', $menu->sort_order ?? 0) }}" required>
                <div class="cms-hint">Lower numbers come first.</div>
            </div>
            @php $vis = old('visibility', $menu->visibility ?: 'all'); @endphp
            <div class="cms-field">
                <span class="cms-label" id="vis-label">Who sees it</span>
                <div class="menu-vis" role="radiogroup" aria-labelledby="vis-label">
                    @foreach (\App\Menu::VISIBILITY as $key => $v)
                        <label class="menu-vis-opt">
                            <input type="radio" name="visibility" value="{{ $key }}" {{ $vis === $key ? 'checked' : '' }}>
                            <span><strong>{{ $v['label'] }}</strong><small>{{ $v['hint'] }}</small></span>
                        </label>
                    @endforeach
                </div>
                @if ($errors->has('visibility'))<div class="cms-error">{{ $errors->first('visibility') }}</div>@endif
                <div class="cms-hint">A sub-item is only seen when its parent is seen too.</div>
            </div>
            <label class="cms-check">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $isNew ? true : $menu->is_active) ? 'checked' : '' }}>
                <span>Show on the website<small>Untick to hide without deleting.</small></span>
            </label>
        </div>
    </div>
</div>

<div class="cms-savebar">
    <a href="{{ route('admin.menus.index') }}" class="btn btn-light">Cancel</a>
    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> {{ $isNew ? 'Create menu item' : 'Save changes' }}</button>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('menu-form');
    var name = document.getElementById('name'), slug = document.getElementById('slug');
    var modelSel = document.getElementById('model_name'), typeSel = document.getElementById('menu_type');

    function slugify(v) { return v.toLowerCase().trim().replace(/[^a-z0-9\s-]/g, '').replace(/[\s_]+/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, ''); }
    // Slugs must be unique: if one is taken by another item, add -2, -3, …
    var takenSlugs = @json($takenSlugs);
    function uniqueSlug(v) {
        var base = slugify(v) || 'menu-item', candidate = base, n = 2;
        while (takenSlugs.indexOf(candidate) !== -1) { candidate = base + '-' + n++; }
        return candidate;
    }
    name.addEventListener('input', function () { if (slug.dataset.auto === '1') slug.value = uniqueSlug(name.value); });
    slug.addEventListener('input', function () { slug.dataset.auto = slug.value ? '0' : '1'; });

    function sync() {
        var link = form.querySelector('input[name=link_type]:checked').value;
        form.querySelectorAll('[data-when]').forEach(function (el) { el.style.display = el.dataset.when === link ? '' : 'none'; });
        form.querySelectorAll('[data-model]').forEach(function (box) {
            var on = link === 'model' && box.dataset.model === modelSel.value;
            box.style.display = on ? '' : 'none';
            var sel = box.querySelector('select');
            if (on) { sel.name = sel.dataset.field; sel.required = true; } else { sel.removeAttribute('name'); sel.required = false; }
        });
        modelSel.required = link === 'model';
        // a leftover page type would make the server demand a page even for web-address links
        if (link === 'model') { modelSel.name = 'model_name'; } else { modelSel.removeAttribute('name'); }
        document.getElementById('menu-type-hint').textContent = typeSel.options[typeSel.selectedIndex].dataset.hint;
    }
    form.addEventListener('change', sync);
    sync();

    // ----- Page picker: click a page to fill in the web address -----
    var urlInput = document.getElementById('custom_url');
    var picker = document.getElementById('url-picker');
    var search = document.getElementById('url-search');
    var items = picker.querySelectorAll('.url-item');

    // brief highlight so the user notices a field was filled in for them
    function flash(el) {
        el.classList.remove('is-flash');
        void el.offsetWidth;
        el.classList.add('is-flash');
    }

    function markSelected() {
        var current = urlInput.value.trim();
        items.forEach(function (btn) {
            var on = current !== '' && btn.dataset.url === current;
            btn.classList.toggle('is-selected', on);
            btn.setAttribute('aria-pressed', on ? 'true' : 'false');
            if (on) btn.closest('details').open = true;
        });
    }

    items.forEach(function (btn) {
        btn.addEventListener('click', function () {
            urlInput.value = btn.dataset.url;
            // a new item usually gets the page's name; never overwrite a name the user typed
            if (!name.value.trim()) {
                name.value = btn.dataset.label;
            }
            // the slug always follows the chosen page (made unique); typing a new name later keeps updating it
            slug.value = uniqueSlug(btn.dataset.label);
            slug.dataset.auto = '1';
            slug.classList.remove('is-invalid');
            flash(slug);
            urlInput.classList.remove('is-invalid');
            markSelected();
        });
    });
    urlInput.addEventListener('input', markSelected);

    search.addEventListener('input', function () {
        var q = search.value.trim().toLowerCase(), any = false;
        picker.querySelectorAll('.url-group').forEach(function (group) {
            var shown = 0;
            group.querySelectorAll('li').forEach(function (li) {
                var btn = li.querySelector('.url-item');
                var hit = !q || (btn.dataset.label + ' ' + btn.dataset.url).toLowerCase().indexOf(q) !== -1;
                li.hidden = !hit;
                if (hit) shown++;
            });
            group.hidden = q !== '' && shown === 0;
            if (q) group.open = shown > 0;
            group.querySelector('.url-group-count').textContent = q ? shown : group.querySelectorAll('li').length;
            if (shown) any = true;
        });
        picker.querySelector('.url-noresults').hidden = any || !q;
    });
    // Enter in the search box would submit the menu form
    search.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });

    markSelected();
});
</script>

<style>
    .url-picker { margin-top: 14px; border: 1px solid var(--cms-border); border-radius: var(--cms-radius); background: var(--cms-surface); overflow: hidden; }
    .url-picker-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 10px 12px; border-bottom: 1px solid var(--cms-border); background: var(--cms-subtle); }
    .url-picker-title { font-size: 13px; font-weight: 600; color: var(--cms-text); }
    .url-picker-title i { color: var(--cms-muted); margin-right: 4px; }
    .url-picker-head .cms-search { max-width: 260px; }
    .url-picker-body { max-height: 360px; overflow-y: auto; }
    .url-group + .url-group { border-top: 1px solid var(--cms-border); }
    .url-group summary { display: flex; align-items: center; gap: 8px; padding: 10px 12px; cursor: pointer; font-size: 13px; font-weight: 600; color: var(--cms-text-2); list-style: none; user-select: none; }
    .url-group summary::-webkit-details-marker { display: none; }
    .url-group summary::before { content: "\f054"; font-family: "Font Awesome 5 Free"; font-weight: 900; font-size: 10px; color: var(--cms-faint); width: 10px; transition: transform .15s; }
    .url-group[open] summary::before { transform: rotate(90deg); }
    .url-group summary:hover { background: var(--cms-subtle); }
    .url-group summary:focus-visible { outline: 2px solid var(--cms-primary); outline-offset: -2px; }
    .url-group summary > i { color: var(--cms-muted); width: 14px; text-align: center; }
    .url-group-count { margin-left: auto; font-size: 12px; font-weight: 500; color: var(--cms-muted); background: var(--cms-bg); border: 1px solid var(--cms-border); border-radius: 999px; padding: 0 8px; }
    .url-group-hint, .url-group-empty { padding: 0 12px 10px 42px; font-size: 12.5px; color: var(--cms-muted); }
    .url-group ul { list-style: none; margin: 0; padding: 0 8px 8px; }
    .url-item { display: flex; align-items: center; gap: 8px; width: 100%; min-height: 38px; padding: 7px 10px 7px 26px; border: 1px solid transparent; border-radius: var(--cms-radius-sm); background: none; text-align: left; font-size: 13.5px; color: var(--cms-text); cursor: pointer; }
    .url-item:hover { background: var(--cms-primary-soft); }
    .url-item:focus-visible { outline: 2px solid var(--cms-primary); outline-offset: 1px; }
    .url-item-label { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .url-item-path { font-size: 12px; color: var(--cms-muted); background: none; padding: 0; white-space: nowrap; }
    .url-item-check { color: var(--cms-primary); font-size: 12px; visibility: hidden; }
    .url-item.is-selected { background: var(--cms-primary-soft); border-color: var(--cms-primary); }
    .url-item.is-selected .url-item-label { font-weight: 600; }
    .url-item.is-selected .url-item-check { visibility: visible; }
    .is-flash { animation: cms-flash 1.2s ease-out; }
    @keyframes cms-flash { 0%, 30% { background-color: var(--cms-primary-soft); border-color: var(--cms-primary); } 100% { background-color: #fff; } }
    @media (prefers-reduced-motion: reduce) { .is-flash { animation: none; } }
    .url-noresults { padding: 16px 12px; font-size: 13px; color: var(--cms-muted); text-align: center; }
    @media (max-width: 575px) { .url-item-path { display: none; } .url-picker-head .cms-search { max-width: none; } }
</style>

<style>
    .menu-vis { display: grid; gap: 6px; }
    .menu-vis-opt { display: flex; gap: 10px; align-items: flex-start; border: 1px solid var(--cms-border); border-radius: var(--cms-radius-sm); padding: 8px 12px; margin: 0; cursor: pointer; font-weight: 400; }
    .menu-vis-opt:has(input:checked) { border-color: var(--cms-primary); background: var(--cms-primary-soft); }
    .menu-vis-opt input { margin-top: 4px; }
    .menu-vis-opt strong { display: block; font-size: 13.5px; color: var(--cms-text); }
    .menu-vis-opt small { display: block; font-size: 12px; color: var(--cms-muted); }
</style>
