@extends('layouts.admin')
{{-- New / edit a static page. Left: title, address, HTML. Right: publish, layout, delete. --}}
@php
    $isNew = !$page->id;
    $SP = \App\Support\StaticPages::class;
    $status = (string) old('status', (string) (int) $page->status);
    $layout = old('layout', $page->layout);
    $slug = old('slug', $page->slug);
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
@endphp
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', [
        'title' => $isNew ? 'New static page' : $page->title,
        'subtitle' => $isNew ? 'Paste the HTML, give it an address, then publish.' : ((int) $page->status ? 'Published' : 'Draft') . ' · ' . $SP::url($page->slug),
        'crumbs' => ['Static pages' => route('admin.static-pages.index'), ($isNew ? 'New' : $page->title) => null],
    ])
        @slot('actions')
            @unless($isNew)
                <a href="{{ $SP::url($page->slug) }}" target="_blank" rel="noopener" class="btn btn-light"><i class="fas fa-external-link-alt" aria-hidden="true"></i> {{ (int) $page->status ? 'Open page' : 'Preview' }}</a>
            @endunless
        @endslot
    @endcomponent

    @if($errors->any())
        <div class="cms-alert cms-alert-error" role="alert">
            <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
            <div><strong>Nothing was saved. Please fix:</strong>
                <ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <form id="sp-form" method="post" enctype="multipart/form-data" novalidate
          action="{{ $isNew ? route('admin.static-pages.store') : route('admin.static-pages.update', $page->id) }}">
        @csrf
        <div class="row">
            <div class="col-xl-8">
                <section class="cms-card">
                    <h2 class="cms-card-title">Page</h2>
                    <div class="cms-field">
                        <label for="sp-title">Title <span class="cms-req">*</span></label>
                        <input id="sp-title" name="title" type="text" maxlength="150" required class="form-control{{ $err('title') }}" value="{{ old('title', $page->title) }}" placeholder="e.g. Dental offer 2027">
                        <div class="cms-hint">Shown in the admin, and in the browser tab when the page is inside the website.</div>
                        @if($errors->has('title'))<div class="cms-error">{{ $errors->first('title') }}</div>@endif
                    </div>
                    <div class="cms-field mb-0">
                        <label for="sp-slug">Address</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text sp-mono">{{ rtrim(url('/'), '/') }}/</span></div>
                            <input id="sp-slug" name="slug" type="text" maxlength="100" class="form-control sp-mono{{ $err('slug') }}" value="{{ $slug }}"
                                   placeholder="offer-2027" data-sp-slug @if($slug !== '') data-touched="1" @endif autocomplete="off" spellcheck="false">
                            @unless($isNew)
                                <div class="input-group-append"><button type="button" class="btn btn-light" data-sp-copy="{{ $SP::url($page->slug) }}"><i class="fas fa-copy" aria-hidden="true"></i> Copy</button></div>
                            @endunless
                        </div>
                        <div class="cms-hint">Small letters, numbers and dashes. Left empty, it is made from the title.@unless($isNew) Changing it breaks links to the old address.@endunless</div>
                        @if($errors->has('slug'))<div class="cms-error">{{ $errors->first('slug') }}</div>@endif
                    </div>
                </section>

                <section class="cms-card">
                    <h2 class="cms-card-title">HTML</h2>
                    <div class="cms-field">
                        <textarea id="sp-html" name="html" class="form-control sp-code{{ $err('html') }}" rows="22" spellcheck="false" aria-label="Page HTML"
                                  placeholder="&lt;!DOCTYPE html&gt;&#10;&lt;html&gt;&#10;  &lt;head&gt;…&lt;/head&gt;&#10;  &lt;body&gt;…&lt;/body&gt;&#10;&lt;/html&gt;">{{ old('html', $page->html) }}</textarea>
                        @if($errors->has('html'))<div class="cms-error">{{ $errors->first('html') }}</div>@endif
                    </div>
                    <div class="cms-field mb-0">
                        <label for="sp-file">Or upload an .html file <span class="text-muted font-weight-normal">(replaces the HTML above)</span></label>
                        <input id="sp-file" name="html_file" type="file" accept=".html,.htm,text/html" class="form-control-file{{ $err('html_file') }}">
                        @if($errors->has('html_file'))<div class="cms-error">{{ $errors->first('html_file') }}</div>@endif
                        <div class="cms-hint">Images, CSS and scripts must use full web addresses (https://…) or files already on the site, e.g. {{ url('/uploads/…') }}.</div>
                    </div>
                </section>
            </div>

            <div class="col-xl-4">
                <section class="cms-card">
                    <h2 class="cms-card-title">Publish</h2>
                    <div class="sp-choices mb-3" role="radiogroup" aria-label="Status">
                        <label class="sp-choice"><input type="radio" name="status" value="0" @if($status === '0') checked @endif>
                            <span><strong>Draft</strong><small>Only signed-in admins can open it.</small></span></label>
                        <label class="sp-choice"><input type="radio" name="status" value="1" @if($status === '1') checked @endif>
                            <span><strong>Published</strong><small>Anyone with the address can open it.</small></span></label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">{{ $isNew ? 'Create page' : 'Save' }}</button>
                </section>

                <section class="cms-card">
                    <h2 class="cms-card-title">Layout</h2>
                    <div class="sp-choices" role="radiogroup" aria-label="Layout">
                        <label class="sp-choice"><input type="radio" name="layout" value="full" @if($layout !== 'site') checked @endif data-sp-layout>
                            <span><strong>Full page</strong><small>The HTML is the whole page, shown exactly as pasted. Use this for a complete .html file.</small></span></label>
                        <label class="sp-choice"><input type="radio" name="layout" value="site" @if($layout === 'site') checked @endif data-sp-layout>
                            <span><strong>Inside the website</strong><small>Shown between the site’s menu and footer. Paste only the content (no &lt;html&gt; or &lt;head&gt;).</small></span></label>
                    </div>
                    @if($errors->has('layout'))<div class="cms-error">{{ $errors->first('layout') }}</div>@endif
                    <div class="cms-field mt-3 mb-0" data-sp-meta @if($layout !== 'site') hidden @endif>
                        <label for="sp-meta">Description for Google <span class="text-muted font-weight-normal">(optional)</span></label>
                        <textarea id="sp-meta" name="meta_description" maxlength="300" rows="3" class="form-control{{ $err('meta_description') }}">{{ old('meta_description', $page->meta_description) }}</textarea>
                    </div>
                </section>

                @unless($isNew)
                    <section class="cms-card">
                        <p class="cms-hint mt-0 mb-2">To link it from the site’s menu, add {{ '/' . $page->slug }} in CMS → Menu.</p>
                        <button type="submit" form="sp-delete" class="btn btn-light btn-block"><i class="fas fa-trash-alt" aria-hidden="true"></i> Delete page</button>
                    </section>
                @endunless
            </div>
        </div>
    </form>
    @unless($isNew)
        <form id="sp-delete" method="post" action="{{ route('admin.static-pages.destroy', $page->id) }}"
              data-confirm-title="Delete this page?" data-confirm="“{{ $page->title }}” will be deleted and /{{ $page->slug }} will stop working. Its HTML is kept in the activity log.">
            @csrf
        </form>
    @endunless
</div>
<style>
    .sp-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 13px; }
    .cms-page textarea.sp-code { font: 13px/1.5 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; min-height: 420px; tab-size: 2; white-space: pre; overflow-wrap: normal; overflow-x: auto; }
    .sp-choices { display: grid; gap: 8px; }
    .sp-choice { display: flex; gap: 10px; align-items: flex-start; border: 1px solid var(--cms-border); border-radius: var(--cms-radius-sm); padding: 10px 12px; margin: 0; cursor: pointer; font-weight: 400; }
    .sp-choice:has(input:checked) { border-color: var(--cms-primary); background: var(--cms-primary-soft); }
    .sp-choice input { margin-top: 4px; }
    .sp-choice strong { display: block; color: var(--cms-text); font-size: 14px; }
    .sp-choice small { display: block; color: var(--cms-muted); font-size: 12.5px; line-height: 1.4; }
</style>
<script>
(function () {
    var title = document.getElementById('sp-title'), slug = document.querySelector('[data-sp-slug]');
    function slugify(s) { return s.toLowerCase().normalize('NFKD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 100); }
    // the address follows the title until the admin types one
    title.addEventListener('input', function () { if (!slug.dataset.touched) { slug.value = slugify(title.value); } });
    slug.addEventListener('input', function () { slug.dataset.touched = slug.value ? '1' : ''; });
    slug.addEventListener('blur', function () { slug.value = slugify(slug.value); });

    var meta = document.querySelector('[data-sp-meta]');
    document.querySelectorAll('[data-sp-layout]').forEach(function (r) {
        r.addEventListener('change', function () { meta.hidden = r.value !== 'site' || !r.checked; });
    });

    // Tab in the HTML box indents instead of leaving the box
    document.getElementById('sp-html').addEventListener('keydown', function (e) {
        if (e.key !== 'Tab' || e.shiftKey) { return; }
        e.preventDefault();
        var t = e.target, s = t.selectionStart;
        t.value = t.value.slice(0, s) + '  ' + t.value.slice(t.selectionEnd);
        t.selectionStart = t.selectionEnd = s + 2;
    });

    var copy = document.querySelector('[data-sp-copy]');
    if (copy) {
        copy.addEventListener('click', function () {
            var done = function () { copy.innerHTML = '<i class="fas fa-check" aria-hidden="true"></i> Copied'; };
            if (navigator.clipboard) { navigator.clipboard.writeText(copy.dataset.spCopy).then(done); }
            else { var i = document.createElement('input'); i.value = copy.dataset.spCopy; document.body.appendChild(i); i.select(); document.execCommand('copy'); i.remove(); done(); }
        });
    }
})();
</script>
@endsection
