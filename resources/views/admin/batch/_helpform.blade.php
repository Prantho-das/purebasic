{{-- Add / edit a help item (HelpController). A tutorial is a video link; an answer is rich text shown on the
     Help page and the course pages' FAQ. Needs $item (null when adding). --}}
@php
    $isTutorial = (int) old('is_tutorial', $item ? (int) $item->is_tutorial : 0) === 1;
    $details = $item ? (string) $item->details : '';
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
@endphp
@component('admin.components.page-header', ['title' => $item ? 'Edit help item' : 'Add help item', 'sub' => 'Shown on the Help page'])
    <a href="{{ url('/admin/help') }}" class="btn btn-secondary btn-sm">Back to help</a>
@endcomponent

@include('admin.inc.flash')
@if($errors->any())
    <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
@endif

<form method="post" action="{{ url($item ? '/admin/help/update' : '/admin/help/add') }}" class="ad-form" novalidate>
    @csrf
    @if($item)<input type="hidden" name="helpid" value="{{ $item->id }}">@endif
    <div class="ad-grid-main">
        <section class="ad-card">
            <div class="ad-card__body">
                <fieldset class="form-group">
                    <legend class="col-form-label pt-0">Type</legend>
                    <div class="ad-choice">
                        <label class="ad-choice__opt">
                            <input type="radio" name="is_tutorial" value="0" data-help-type @if(!$isTutorial) checked @endif>
                            <span><strong>Answer</strong><small>A question and its answer, with formatting.</small></span>
                        </label>
                        <label class="ad-choice__opt">
                            <input type="radio" name="is_tutorial" value="1" data-help-type @if($isTutorial) checked @endif>
                            <span><strong>Tutorial video</strong><small>A YouTube link, shown as a video.</small></span>
                        </label>
                    </div>
                </fieldset>

                <div class="form-group">
                    <label for="h-title">{{ $isTutorial ? 'Title' : 'Question' }}</label>
                    <input id="h-title" name="title" type="text" maxlength="255" class="form-control{{ $err('title') }}" value="{{ old('title', $item ? $item->title : '') }}" required>
                    @if($errors->has('title'))<div class="invalid-feedback">{{ $errors->first('title') }}</div>@endif
                </div>

                <div class="form-group" data-help-panel="1" @if(!$isTutorial) hidden @endif>
                    <label for="h-url">Video link</label>
                    <input id="h-url" name="video_url" type="url" maxlength="500" class="form-control{{ $err('video_url') }}" placeholder="https://www.youtube.com/watch?v=…"
                           value="{{ old('video_url', $isTutorial ? trim($details) : '') }}">
                    @if($errors->has('video_url'))<div class="invalid-feedback">{{ $errors->first('video_url') }}</div>@endif
                </div>

                <div class="form-group" data-help-panel="0" @if($isTutorial) hidden @endif>
                    <label for="h-answer">Answer</label>
                    <textarea id="h-answer" name="answer" rows="8" class="form-control{{ $err('answer') }}" data-rich-text="240">{{ old('answer', $isTutorial ? '' : \App\Support\RichText::show($details)) }}</textarea>
                    @if($errors->has('answer'))<div class="invalid-feedback d-block">{{ $errors->first('answer') }}</div>@endif
                </div>
            </div>
        </section>

        <aside>
            <section class="ad-card">
                <div class="ad-card__body">
                    <div class="form-group">
                        <label for="h-serial">Order</label>
                        <input id="h-serial" name="serial" type="number" min="0" max="100000" class="form-control{{ $err('serial') }}" value="{{ old('serial', $item ? $item->serial : '') }}">
                        <small class="form-text text-muted">Lower numbers show first.</small>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">{{ $item ? 'Save' : 'Add help item' }}</button>
                </div>
            </section>
        </aside>
    </div>
</form>

@section('admin_js')
<script>
(function () {
    var radios = document.querySelectorAll('[data-help-type]');
    var label = document.querySelector('label[for="h-title"]');
    function sync() {
        var v = document.querySelector('[data-help-type]:checked').value;
        document.querySelectorAll('[data-help-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-help-panel') !== v; });
        label.textContent = v === '1' ? 'Title' : 'Question';
    }
    radios.forEach(function (r) { r.addEventListener('change', sync); });
})();
</script>
@endsection
