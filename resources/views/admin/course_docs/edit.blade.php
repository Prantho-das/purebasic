@extends('layouts.admin')
{{-- Edit a class schedule / course content document. Left: the page (details, weeks or sections).
     Right: publish + save, the public address, and which course cards link to it. --}}
@php
    $Docs = \App\Services\Admin\CourseDocuments::class;
    $isSchedule = $k['key'] === 'schedule';
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    // after a failed save, show what was sent
    $list = old('items') !== null ? array_values((array) old('items')) : array_map(function ($it) { return (array) $it; }, $items->all());
    $status = (string) old('status', (string) (int) $doc->status);
    $publicUrl = $Docs::publicUrl($doc);
    $usingIds = $cards->pluck('id')->all();
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $doc->title,
        'sub' => $k['label'] . ' · ' . ((int) $doc->status ? 'published' : 'draft') . ' · ' . count($items) . ' ' . strtolower(count($items) === 1 ? $k['item'] : $k['items']),
    ])
        <a href="{{ $Docs::adminUrl($k['key']) }}" class="btn btn-secondary btn-sm">All {{ strtolower($k['plural']) }}</a>
        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><i class="fas fa-external-link-alt" aria-hidden="true"></i> {{ (int) $doc->status ? 'Open page' : 'Preview' }}</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            @if($errors->count() === 1){{ $errors->first() }}@else
                <ul class="mb-0 pl-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            @endif
        </div>
    @endif

    <div class="ad-grid-main">
        <form id="doc-form" method="post" action="{{ $Docs::adminUrl($k['key'], $doc->id) }}" class="ad-form" novalidate data-doc-form data-kind="{{ $k['key'] }}">
            @csrf
            <section class="ad-card" aria-labelledby="sec-page">
                <div class="ad-card__head"><h2 class="ad-card__title" id="sec-page">Page</h2></div>
                <div class="ad-card__body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="d-title">Title <span class="text-muted">(in the admin)</span></label>
                            <input id="d-title" name="title" type="text" maxlength="150" required class="form-control{{ $err('title') }}" value="{{ old('title', $doc->title) }}">
                            @if($errors->has('title'))<div class="invalid-feedback">{{ $errors->first('title') }}</div>@endif
                        </div>
                        <div class="form-group col-md-6">
                            <label for="d-heading">Heading <span class="text-muted">(top of the page)</span></label>
                            <input id="d-heading" name="heading" type="text" maxlength="200" class="form-control{{ $err('heading') }}" value="{{ old('heading', $doc->heading) }}" placeholder="{{ $doc->title }}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="d-intro">Introduction <span class="text-muted">(optional)</span></label>
                        <textarea id="d-intro" name="intro" class="form-control" data-rich-text="140" placeholder="{{ $isSchedule ? 'e.g. Live classes are on Zoom at 9 pm. Exams open at 6 am.' : 'What students get in this course.' }}">{{ old('intro', $doc->intro) }}</textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label for="d-drive">Google Drive link <span class="text-muted">(optional)</span></label>
                        <input id="d-drive" name="drive_url" type="url" maxlength="500" class="form-control{{ $err('drive_url') }}" value="{{ old('drive_url', $doc->drive_url) }}"
                               placeholder="https://drive.google.com/file/d/…/view" data-drive-input aria-describedby="d-drive-help">
                        <small id="d-drive-help" class="form-text text-muted" data-drive-hint>
                            {{ $isSchedule ? 'A PDF or sheet of the whole schedule. It is shown on the page with a download button.' : 'A PDF, document or folder with the course content. It is shown on the page; you can also add sections below, or use only this.' }}
                            Share it as “Anyone with the link can view”.
                        </small>
                        @if($errors->has('drive_url'))<div class="invalid-feedback d-block">{{ $errors->first('drive_url') }}</div>@endif
                    </div>
                </div>
            </section>

            <section class="ad-card" aria-labelledby="sec-items">
                <div class="ad-card__head">
                    <h2 class="ad-card__title" id="sec-items">{{ $k['items'] }} <span class="ad-tabs__n" data-item-count>{{ count($list) }}</span></h2>
                    <div class="ad-card__tools">
                        <button type="button" class="btn btn-secondary btn-sm" data-item-add><i class="fas fa-plus" aria-hidden="true"></i> Add {{ strtolower($k['item']) }}</button>
                    </div>
                </div>
                <div class="ad-card__body">
                    <ol class="ad-items" data-items>
                        @foreach($list as $n => $it)
                            @include('admin.course_docs._item', ['i' => 'k' . $n, 'it' => $it, 'n' => $n + 1])
                        @endforeach
                    </ol>
                    <p class="text-muted mb-0" data-items-empty @if(count($list)) hidden @endif>
                        No {{ strtolower($k['items']) }} yet.{{ $isSchedule ? ' Add week 1; each new week starts the day after the last one ends.' : ' Add sections, or rely on the Google Drive link above.' }}
                    </p>
                    <button type="button" class="btn btn-secondary btn-block mt-3" data-item-add><i class="fas fa-plus" aria-hidden="true"></i> Add {{ strtolower($k['item']) }}</button>
                </div>
            </section>

            <template data-item-template>
                @include('admin.course_docs._item', ['i' => '__KEY__', 'it' => [], 'n' => null])
            </template>
        </form>

        <div>
            <section class="ad-card ad-form-actions" aria-labelledby="sec-save">
                <div class="ad-card__head"><h2 class="ad-card__title" id="sec-save">Publish</h2></div>
                <div class="ad-card__body">
                    <div class="ad-choice ad-choice--compact mb-3" role="radiogroup" aria-label="Status">
                        <label class="ad-choice__opt">
                            <input type="radio" name="status" value="0" form="doc-form" @if($status === '0') checked @endif>
                            <span><strong>Draft</strong><small>Only signed-in admins can open it.</small></span>
                        </label>
                        <label class="ad-choice__opt">
                            <input type="radio" name="status" value="1" form="doc-form" @if($status === '1') checked @endif>
                            <span><strong>Published</strong><small>Anyone with the address can open it.</small></span>
                        </label>
                    </div>
                    @if($errors->has('status'))<div class="text-danger small mb-2">{{ $errors->first('status') }}</div>@endif
                    <button type="submit" form="doc-form" class="btn btn-primary btn-block">Save</button>
                </div>
            </section>

            <section class="ad-card" aria-labelledby="sec-url">
                <div class="ad-card__head"><h2 class="ad-card__title" id="sec-url">Page address</h2></div>
                <div class="ad-card__body">
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control ad-log-path" value="{{ $publicUrl }}" readonly id="d-url" aria-label="Page address">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-secondary" data-copy="#d-url">Copy</button>
                        </div>
                    </div>
                    <small class="form-text text-muted">Fixed: course cards and shared links keep working when you rename it.</small>
                </div>
            </section>

            <section class="ad-card" aria-labelledby="sec-cards">
                <div class="ad-card__head"><h2 class="ad-card__title" id="sec-cards">Course cards</h2></div>
                <div class="ad-card__body">
                    @if($cards->isEmpty())
                        <p class="text-muted">No course card links here yet.</p>
                    @else
                        <p class="mb-2">Linked as {{ $k['card_label'] }} on:</p>
                        <ul class="ad-plain-list mb-3">
                            @foreach($cards as $c)<li>{{ $c->title }} @if(!(int) $c->status)<span class="text-muted">(hidden)</span>@endif</li>@endforeach
                        </ul>
                    @endif

                    <form method="post" action="{{ $Docs::adminUrl($k['key'], $doc->id . '/cards') }}"
                          data-confirm="Replace the {{ $k['card_label'] }} of the ticked course cards with this page? Their old links are kept in the activity log." >
                        @csrf
                        <details @if(!(int) $doc->status) hidden @endif>
                            <summary class="ad-link-summary">Use on more course cards</summary>
                            <div class="ad-card-pick mt-2">
                                @foreach($allCards as $c)
                                    @php($linked = in_array($c->id, $usingIds))
                                    <label class="ad-card-pick__row @if($linked) is-linked @endif">
                                        <input type="checkbox" name="cards[]" value="{{ $c->id }}" @if($linked) checked disabled @endif>
                                        <span>
                                            {{ $c->title }}
                                            <small>
                                                @if($linked) Linked here
                                                @elseif(\App\Batchpackage::webLink($c->link)) Now: {{ \Illuminate\Support\Str::limit(preg_replace('#^https?://#', '', $c->link), 46) }}
                                                @else No {{ $k['card_label'] }} yet @endif
                                            </small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <button type="submit" class="btn btn-secondary btn-sm btn-block mt-2">Link ticked cards here</button>
                        </details>
                        @if(!(int) $doc->status)<p class="text-muted small mb-0">Publish it first, then link course cards to it.</p>@endif
                    </form>
                </div>
            </section>

            <section class="ad-card" aria-labelledby="sec-danger">
                <div class="ad-card__body">
                    @if($cards->isEmpty())
                        <a data-post data-confirm="Delete “{{ $doc->title }}”? The page stops working. Its content is kept in the activity log." data-confirm-label="Delete"
                           href="{{ $Docs::adminUrl($k['key'], $doc->id . '/delete') }}" class="btn btn-secondary btn-sm btn-block"><i class="fas fa-trash-alt" aria-hidden="true"></i> Delete</a>
                    @else
                        <p class="text-muted small mb-0" id="sec-danger">Can’t be deleted while course cards link to it.</p>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection

@section('admin_js')
<script>
(function ($) {
    var form = document.querySelector('[data-doc-form]');
    if (!form) return;
    var kind = form.getAttribute('data-kind');
    var list = form.querySelector('[data-items]');
    var tpl = form.querySelector('[data-item-template]');
    var itemWord = kind === 'schedule' ? 'Week' : 'Section';
    var seq = 0;

    function items() { return Array.prototype.slice.call(list.querySelectorAll(':scope > [data-item]')); }
    function renumber() {
        items().forEach(function (li, i) {
            li.querySelector('[data-item-n]').textContent = i + 1;
            li.querySelector('[data-item-title]').setAttribute('placeholder', itemWord + ' ' + (i + 1));
        });
        form.querySelector('[data-item-count]').textContent = items().length;
        form.querySelector('[data-items-empty]').hidden = items().length > 0;
    }
    function addDays(iso, n) {
        if (!iso) return '';
        var d = new Date(iso + 'T00:00:00'); d.setDate(d.getDate() + n);
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }
    function lazyRich(scope) {
        $(scope).find('details[open] textarea[data-rich-text-lazy]').each(function () {
            this.setAttribute('data-rich-text', this.getAttribute('data-rich-text-lazy'));
            this.removeAttribute('data-rich-text-lazy');
            window.adRichText && window.adRichText(this);
        });
    }

    function add() {
        var key = 'n' + Date.now() + (seq++);
        var html = tpl.innerHTML.replace(/__KEY__/g, key);
        var wrap = document.createElement('ol'); wrap.innerHTML = html.trim();
        var li = wrap.firstElementChild;
        var prev = items().pop();
        list.appendChild(li);
        li.querySelector('[data-item-title]').value = itemWord + ' ' + items().length;
        if (kind === 'schedule') {
            // a new week starts the day after the last one ends; live class on day 1, exam on day 7 (as on the old schedule page)
            var start = '';
            if (prev) {
                var pe = prev.querySelector('[data-f="ends_on"]').value, ps = prev.querySelector('[data-f="starts_on"]').value;
                start = pe ? addDays(pe, 1) : (ps ? addDays(ps, 7) : '');
            }
            if (start) {
                li.querySelector('[data-f="starts_on"]').value = start;
                li.querySelector('[data-f="ends_on"]').value = addDays(start, 6);
                li.querySelector('[data-f="live_on"]').value = start;
                li.querySelector('[data-f="exam_on"]').value = addDays(start, 6);
            }
        }
        window.adRichText && window.adRichText(li);
        renumber();
        li.querySelector(kind === 'schedule' && !start ? '[data-f="starts_on"]' : '[data-item-title]').focus();
    }

    form.closest('.ad-grid-main').addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b || !form.contains(b)) return;
        if (b.hasAttribute('data-item-add')) { add(); return; }
        var li = b.closest('[data-item]');
        if (!li) return;
        if (b.hasAttribute('data-item-remove')) {
            var t = li.querySelector('[data-item-title]').value || itemWord;
            if (window.confirm('Remove “' + t + '”? It is gone when you save.')) { $(li).find('textarea[data-rich-text]').each(function () { if ($(this).data('rt-ready')) $(this).summernote('destroy'); }); li.remove(); renumber(); }
            return;
        }
        if (b.hasAttribute('data-item-move')) {
            var dir = parseInt(b.getAttribute('data-item-move'), 10);
            var sib = dir < 0 ? li.previousElementSibling : li.nextElementSibling;
            if (!sib) return;
            // Summernote doesn't survive being moved: take the editors down and set them up again
            var $rt = $(li).add(sib).find('textarea[data-rich-text]');
            $rt.each(function () {
                var $t = $(this);
                if (!$t.data('rt-ready')) return;
                var code = $t.summernote('code');
                $t.summernote('destroy');
                $t.val(code).data('rt-ready', false);
            });
            if (dir < 0) list.insertBefore(li, sib); else list.insertBefore(sib, li);
            window.adRichText && window.adRichText(li); window.adRichText && window.adRichText(sib);
            renumber(); b.focus();
        }
    });
    list.addEventListener('toggle', function (e) { if (e.target.matches('details[data-item-more]')) lazyRich(e.target.closest('[data-item]')); }, true);
    lazyRich(list);

    // Google Drive hint under link fields
    function driveHint(input) {
        var hint = input.parentNode.querySelector('[data-drive-hint]');
        if (!hint) return;
        if (!hint.hasAttribute('data-default')) hint.setAttribute('data-default', hint.innerHTML);
        var v = input.value.trim(), msg = null, ok = true;
        if (/^https:\/\/drive\.google\.com\/drive\/(u\/\d+\/)?folders\//.test(v)) msg = 'Google Drive folder: students see its files in a list.';
        else if (/^https:\/\/(drive|docs)\.google\.com\/(file|document|spreadsheets|presentation)\/d\//.test(v)) msg = 'Google Drive file: shown on the page with an open button.';
        else if (v && !/^https?:\/\//i.test(v)) { msg = 'Use the full address, starting with https://'; ok = false; }
        else if (v) msg = 'Not a Google Drive link: shown as a button.';
        hint.innerHTML = msg ? '' : hint.getAttribute('data-default');
        if (msg) hint.textContent = msg;
        hint.classList.toggle('text-danger', !ok); hint.classList.toggle('text-muted', ok);
    }
    form.addEventListener('input', function (e) { if (e.target.matches('[data-drive-input]')) driveHint(e.target); });
    form.querySelectorAll('[data-drive-input]').forEach(function (i) { if (i.value) driveHint(i); });

    document.querySelectorAll('[data-copy]').forEach(function (b) {
        b.addEventListener('click', function () {
            var el = document.querySelector(b.getAttribute('data-copy')); el.select();
            (navigator.clipboard ? navigator.clipboard.writeText(el.value) : Promise.resolve(document.execCommand('copy')))
                .then(function () { b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy'; }, 1500); });
        });
    });

    // warn before leaving with unsaved changes
    var dirty = false;
    form.addEventListener('input', function () { dirty = true; });
    $(form).on('summernote.change', function () { dirty = true; });
    form.addEventListener('submit', function () { dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})(jQuery);
</script>
@endsection
