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
                    @if ($errors->has('slug'))<div class="cms-error">{{ $errors->first('slug') }}</div>@else<div class="cms-hint">A unique ID. Filled in from the name.</div>@endif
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
                @if ($errors->has('custom_url'))<div class="cms-error">{{ $errors->first('custom_url') }}</div>@else<div class="cms-hint">Full address for other websites, or a path such as <code>/contact</code> for pages on this site.</div>@endif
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
    name.addEventListener('input', function () { if (slug.dataset.auto === '1') slug.value = slugify(name.value); });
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
});
</script>
