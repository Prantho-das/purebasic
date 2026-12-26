@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
@php
    // Value to show in a field: what was just submitted (after a validation error), else the saved/default value.
    $val = function ($key, $name, $value) {
        return old("s.$key.$name", $value);
    };
@endphp
<div class="cms-page">
    @component('admin.inc.cms-header', [
        'title' => $page['title'] . ' page',
        'subtitle' => 'Edit each section below, then save. Sections you switch off are hidden from the page.',
        'crumbs' => ['Pages' => route('admin.pages.index'), $page['title'] => null],
    ])
        @slot('actions')
            <a href="{{ url($page['url']) }}" target="_blank" rel="noopener" class="btn btn-light"><i class="fas fa-external-link-alt"></i> View page</a>
        @endslot
    @endcomponent

    @unless ($tableReady)
        <div class="cms-alert cms-alert-warning">
            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
            <div>Saving is turned off until the database is updated. Run <code>php artisan migrate</code> on the server, then reload this page.</div>
        </div>
    @endunless

    @if ($errors->any())
        <div class="cms-alert cms-alert-error">
            <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
            <div><strong>Nothing was saved. Please fix:</strong>
                <ul class="mb-0 pl-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <form id="page-form" action="{{ route('admin.pages.update', $slug) }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-xl-9">
                @foreach ($page['sections'] as $key => $section)
                    @php
                        $data = $content[$key];
                        $visible = old("s.$key._visible", $data['_visible'] ? '1' : null);
                        if ($errors->any() && !empty($section['toggle'])) $visible = old("s.$key._visible");
                    @endphp
                    <section class="cms-card pg-section {{ !empty($section['toggle']) && !$visible ? 'is-off' : '' }}" id="sec-{{ $key }}">
                        <div class="pg-section-head">
                            <span class="cms-tile-icon"><i class="fas {{ $section['icon'] ?? 'fa-square' }}" aria-hidden="true"></i></span>
                            <div class="pg-section-title">
                                <h2>{{ $loop->iteration }}. {{ $section['label'] }}</h2>
                                @if (!empty($section['help']))<p>{{ $section['help'] }}</p>@endif
                            </div>
                            @if (!empty($section['toggle']))
                                <div class="custom-control custom-switch pg-toggle">
                                    <input type="checkbox" class="custom-control-input pg-visible" id="vis-{{ $key }}" name="s[{{ $key }}][_visible]" value="1" {{ $visible ? 'checked' : '' }}>
                                    <label class="custom-control-label" for="vis-{{ $key }}">Show on page</label>
                                </div>
                            @endif
                        </div>
                        <div class="pg-off-note"><i class="fas fa-eye-slash"></i> This section is hidden from the page. Its content is kept, so you can switch it back on any time.</div>

                        <div class="row pg-fields">
                            @foreach ($section['fields'] as $name => $field)
                                @php
                                    $id = "f-$key-$name";
                                    $field_name = "s[$key][$name]";
                                    $value = $data[$name] ?? null;
                                    $wide = in_array($field['type'], ['textarea', 'lines', 'cards', 'image', 'file']) || $name === 'heading';
                                @endphp
                                <div class="{{ $wide ? 'col-12' : 'col-md-6' }} cms-field">
                                    @switch($field['type'])
                                        @case('text')
                                            <label for="{{ $id }}">{{ $field['label'] }}</label>
                                            <input type="text" id="{{ $id }}" name="{{ $field_name }}" class="form-control {{ $errors->has("s.$key.$name") ? 'is-invalid' : '' }}"
                                                value="{{ $val($key, $name, $value) }}" maxlength="{{ $field['max'] ?? 255 }}" placeholder="{{ is_string($field['default'] ?? null) ? $field['default'] : '' }}">
                                            @break

                                        @case('textarea')
                                            <label for="{{ $id }}">{{ $field['label'] }}</label>
                                            <textarea id="{{ $id }}" name="{{ $field_name }}" rows="4" class="form-control {{ $errors->has("s.$key.$name") ? 'is-invalid' : '' }}"
                                                maxlength="{{ $field['max'] ?? 1000 }}">{{ $val($key, $name, $value) }}</textarea>
                                            @break

                                        @case('lines')
                                            <label for="{{ $id }}">{{ $field['label'] }}</label>
                                            <textarea id="{{ $id }}" name="{{ $field_name }}" rows="{{ min(8, max(3, count((array) $value) + 1)) }}" class="form-control">{{ $val($key, $name, implode("\n", (array) $value)) }}</textarea>
                                            @break

                                        @case('number')
                                            <label for="{{ $id }}">{{ $field['label'] }}</label>
                                            <input type="number" id="{{ $id }}" name="{{ $field_name }}" class="form-control" style="max-width:140px"
                                                value="{{ $val($key, $name, $value) }}" min="{{ $field['min'] ?? 0 }}" max="{{ $field['max'] ?? 100 }}">
                                            @break

                                        @case('switch')
                                            @php $on = $errors->any() ? old("s.$key.$name") : $value; @endphp
                                            <div class="custom-control custom-switch pt-1">
                                                <input type="checkbox" class="custom-control-input" id="{{ $id }}" name="{{ $field_name }}" value="1" {{ $on ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="{{ $id }}">{{ $field['label'] }}</label>
                                            </div>
                                            @break

                                        @case('image')
                                            <label>{{ $field['label'] }}</label>
                                            <div class="pg-image">
                                                <div class="pg-image-preview">
                                                    @if ($value)
                                                        <img src="{{ asset('storage/' . $value) }}" alt="">
                                                    @else
                                                        <span><i class="far fa-image"></i>No photo yet</span>
                                                    @endif
                                                </div>
                                                <div class="pg-image-body">
                                                    <input type="file" accept="image/jpeg,image/png,image/webp" class="pg-file {{ $errors->has("s.$key.$name") ? 'is-invalid' : '' }}" name="{{ $field_name }}" id="{{ $id }}">
                                                    @if ($value)
                                                        <div class="custom-control custom-checkbox mt-2">
                                                            <input type="checkbox" class="custom-control-input" id="{{ $id }}-rm" name="s[{{ $key }}][{{ $name }}_remove]" value="1">
                                                            <label class="custom-control-label" for="{{ $id }}-rm">Remove this photo</label>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                            @break

                                        @case('file')
                                            <label for="{{ $id }}">{{ $field['label'] }}</label>
                                            <div class="pg-doc">
                                                @if ($value)
                                                    <a class="pg-doc__current" href="{{ asset('storage/' . $value) }}" target="_blank" rel="noopener">
                                                        <i class="far fa-file-pdf" aria-hidden="true"></i> {{ basename($value) }}
                                                    </a>
                                                @else
                                                    <span class="pg-doc__none"><i class="far fa-file-pdf" aria-hidden="true"></i> No file yet</span>
                                                @endif
                                                <input type="file" accept="application/pdf,.pdf" class="pg-pdf {{ $errors->has("s.$key.$name") ? 'is-invalid' : '' }}" name="{{ $field_name }}" id="{{ $id }}">
                                                @if ($value)
                                                    <div class="custom-control custom-checkbox mt-2">
                                                        <input type="checkbox" class="custom-control-input" id="{{ $id }}-rm" name="s[{{ $key }}][{{ $name }}_remove]" value="1">
                                                        <label class="custom-control-label" for="{{ $id }}-rm">Remove this file</label>
                                                    </div>
                                                @endif
                                            </div>
                                            @break

                                        @case('cards')
                                            <label>{{ $field['label'] }}</label>
                                            <div class="pg-cards">
                                                @for ($i = 0; $i < ($field['count'] ?? 4); $i++)
                                                    @php $card = ((array) $value)[$i] ?? ['icon' => 'check', 'title' => '', 'text' => '']; @endphp
                                                    <div class="pg-card">
                                                        <div class="pg-card-num">Card {{ $i + 1 }}</div>
                                                        <label class="cms-label" for="{{ $id }}-{{ $i }}-icon">Icon</label>
                                                        <select id="{{ $id }}-{{ $i }}-icon" name="{{ $field_name }}[{{ $i }}][icon]" class="form-control form-control-sm mb-2">
                                                            @foreach ($icons as $ik => $il)
                                                                <option value="{{ $ik }}" {{ old("s.$key.$name.$i.icon", $card['icon'] ?? '') === $ik ? 'selected' : '' }}>{{ $il }}</option>
                                                            @endforeach
                                                        </select>
                                                        <label class="cms-label" for="{{ $id }}-{{ $i }}-title">Title</label>
                                                        <input type="text" id="{{ $id }}-{{ $i }}-title" name="{{ $field_name }}[{{ $i }}][title]" class="form-control form-control-sm mb-2" maxlength="80"
                                                            value="{{ old("s.$key.$name.$i.title", $card['title'] ?? '') }}">
                                                        <label class="cms-label" for="{{ $id }}-{{ $i }}-text">Text</label>
                                                        <textarea id="{{ $id }}-{{ $i }}-text" name="{{ $field_name }}[{{ $i }}][text]" rows="3" class="form-control form-control-sm" maxlength="300">{{ old("s.$key.$name.$i.text", $card['text'] ?? '') }}</textarea>
                                                    </div>
                                                @endfor
                                            </div>
                                            <div class="cms-hint">A card with an empty title is not shown.</div>
                                            @break
                                    @endswitch

                                    @if (!empty($field['hint']))<div class="cms-hint">{{ $field['hint'] }}</div>@endif
                                    @if ($errors->has("s.$key.$name"))<div class="cms-error">{{ $errors->first("s.$key.$name") }}</div>@endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            <div class="col-xl-3">
                <div class="cms-card pg-aside">
                    <h2 class="cms-card-title"><i class="fas fa-list"></i> Sections</h2>
                    <ol class="pg-toc">
                        @foreach ($page['sections'] as $key => $section)
                            <li>
                                <a href="#sec-{{ $key }}">{{ $section['label'] }}</a>
                                @if (!empty($section['toggle']))
                                    <span class="pg-toc-state" data-for="vis-{{ $key }}"></span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                    <div class="cms-hint mt-3">
                        {{ $updated ? 'Last saved ' . $updated->diffForHumans() . '.' : 'Not saved yet: the page shows its default content.' }}
                    </div>
                </div>
            </div>
        </div>

        <div class="cms-savebar">
            <span class="cms-dirty"><i class="fas fa-circle" style="font-size:8px;vertical-align:middle"></i> You have unsaved changes</span>
            <a href="{{ route('admin.pages.index') }}" class="btn btn-light">Back to pages</a>
            <button type="submit" class="btn btn-primary" id="save-btn" {{ $tableReady ? '' : 'disabled' }}><i class="fas fa-save"></i> Save page</button>
        </div>
    </form>
</div>

<style>
    .pg-section { scroll-margin-top: 80px; }
    .pg-section-head { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 16px; }
    .pg-section-title { flex: 1; min-width: 0; }
    .pg-section-title h2 { font-size: 15.5px; font-weight: 650; margin: 2px 0 2px; color: var(--cms-text); }
    .pg-section-title p { margin: 0; color: var(--cms-muted); font-size: 13px; }
    .pg-toggle { flex-shrink: 0; padding-top: 4px; }
    .pg-toggle .custom-control-label { font-weight: 500; font-size: 13.5px; cursor: pointer; }
    .pg-off-note { display: none; padding: 10px 14px; border-radius: var(--cms-radius-sm); background: var(--cms-subtle); color: var(--cms-muted); font-size: 13px; }
    .pg-section.is-off .pg-off-note { display: block; }
    .pg-section.is-off .pg-fields { display: none; }
    .pg-section.is-off .cms-tile-icon { opacity: .5; }

    .pg-image { display: flex; gap: 16px; align-items: flex-start; }
    .pg-doc { display: flex; flex-direction: column; align-items: flex-start; gap: 8px; }
    .pg-doc__current, .pg-doc__none { display: inline-flex; align-items: center; gap: 8px; padding: 8px 12px; border: 1px solid var(--cms-border); border-radius: var(--cms-radius); background: var(--cms-subtle); font-size: 13px; word-break: break-all; }
    .pg-doc__current i, .pg-doc__none i { color: #D93025; font-size: 16px; }
    .pg-doc__none { color: var(--cms-faint); }
    .pg-image-preview { flex: 0 0 120px; height: 150px; border-radius: var(--cms-radius); border: 1px solid var(--cms-border); background: var(--cms-subtle); overflow: hidden; display: flex; align-items: center; justify-content: center; }
    .pg-image-preview img { width: 100%; height: 100%; object-fit: cover; object-position: top; }
    .pg-image-preview span { display: flex; flex-direction: column; align-items: center; gap: 6px; color: var(--cms-faint); font-size: 12px; }
    .pg-image-preview span i { font-size: 22px; }
    .pg-image-body { padding-top: 6px; min-width: 0; }
    .pg-file { max-width: 100%; font-size: 13px; }

    .pg-cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .pg-card { border: 1px solid var(--cms-border); border-radius: var(--cms-radius-sm); background: var(--cms-subtle); padding: 12px; }
    .pg-card-num { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--cms-muted); margin-bottom: 8px; }
    @media (max-width: 1599px) { .pg-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 575px) { .pg-cards { grid-template-columns: 1fr; } .pg-image { flex-direction: column; } }

    .pg-aside { position: sticky; top: 16px; }
    .pg-toc { margin: 0; padding-left: 20px; }
    .pg-toc li { padding: 4px 0; font-size: 13.5px; }
    .pg-toc a { color: var(--cms-text); }
    .pg-toc a:hover { color: var(--cms-primary); }
    .pg-toc-state { font-size: 11.5px; color: var(--cms-muted); margin-left: 4px; }
    .pg-toc-state.off::before { content: "· hidden"; }
</style>

<script>
(function () {
    var form = document.getElementById('page-form');
    var savebar = form.querySelector('.cms-savebar');
    var dirty = false;
    function markDirty() { if (!dirty) { dirty = true; savebar.classList.add('dirty'); } }

    function syncVisibility() {
        form.querySelectorAll('.pg-visible').forEach(function (box) {
            box.closest('.pg-section').classList.toggle('is-off', !box.checked);
            var state = document.querySelector('.pg-toc-state[data-for="' + box.id + '"]');
            if (state) state.classList.toggle('off', !box.checked);
        });
    }

    form.addEventListener('input', markDirty);
    form.addEventListener('change', function (e) {
        markDirty();
        if (e.target.classList.contains('pg-visible')) syncVisibility();
        // Show the chosen photo straight away.
        if (e.target.classList.contains('pg-file') && e.target.files && e.target.files[0]) {
            var box = e.target.closest('.pg-image').querySelector('.pg-image-preview');
            box.innerHTML = '<img alt="" src="' + URL.createObjectURL(e.target.files[0]) + '">';
        }
    });
    form.addEventListener('submit', function () {
        dirty = false;
        var btn = document.getElementById('save-btn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';
    });
    window.addEventListener('beforeunload', function (e) {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });
    syncVisibility();
})();
</script>
@endsection
