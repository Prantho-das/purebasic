@extends('layouts.admin')
{{-- New class schedule / course content: start blank, copy an earlier one (schedules: with new dates)
     or import an existing schedule page. It is created as a draft and opens in the editor. --}}
@php
    $Docs = \App\Services\Admin\CourseDocuments::class;
    $source = old('source', 'blank');
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $isSchedule = $k['key'] === 'schedule';
@endphp
@section('content')
    @component('admin.components.page-header', ['title' => 'New ' . strtolower($k['label']), 'sub' => 'It starts as a draft; you publish it from the editor.'])
        <a href="{{ $Docs::adminUrl($k['key']) }}" class="btn btn-secondary btn-sm">Back to {{ strtolower($k['plural']) }}</a>
    @endcomponent

    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ $Docs::adminUrl($k['key']) }}" class="ad-form" novalidate>
        @csrf
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-title">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-title">Name</h2></div>
                    <div class="ad-card__body">
                        <div class="form-group mb-0">
                            <label for="d-title">Title</label>
                            <input id="d-title" name="title" type="text" maxlength="150" required class="form-control{{ $err('title') }}" value="{{ old('title') }}"
                                   placeholder="{{ $isSchedule ? 'e.g. 67th Online PG Batch — class schedule' : 'e.g. Online PG Batch — course content' }}" aria-describedby="d-title-help">
                            <small id="d-title-help" class="form-text text-muted">Also used for the page address. Students see the page heading, which you can set in the editor.</small>
                            @if($errors->has('title'))<div class="invalid-feedback">{{ $errors->first('title') }}</div>@endif
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-start">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-start">Start from</h2></div>
                    <div class="ad-card__body">
                        <div class="ad-choice">
                            <label class="ad-choice__opt">
                                <input type="radio" name="source" value="blank" @if($source === 'blank') checked @endif data-source>
                                <span><strong>Blank</strong><small>Add {{ strtolower($k['items']) }} one by one{{ $isSchedule ? '' : ', or just a Google Drive link' }}.</small></span>
                            </label>
                            <label class="ad-choice__opt @if($others->isEmpty()) is-disabled @endif">
                                <input type="radio" name="source" value="copy" @if($source === 'copy') checked @endif @if($others->isEmpty()) disabled @endif data-source>
                                <span><strong>Copy an earlier one</strong><small>{{ $others->isEmpty() ? 'Nothing to copy yet.' : ($isSchedule ? 'Same weeks and topics, moved to new dates.' : 'Same sections and links.') }}</small></span>
                            </label>
                            @if($isSchedule)
                                <label class="ad-choice__opt">
                                    <input type="radio" name="source" value="import" @if($source === 'import') checked @endif data-source>
                                    <span><strong>Import a schedule page</strong><small>Paste the HTML of a page like pgbatch_schedule.html.</small></span>
                                </label>
                            @endif
                        </div>

                        <div class="ad-choice__panel" data-panel="copy" @if($source !== 'copy') hidden @endif>
                            <div class="form-row">
                                <div class="form-group col-md-{{ $isSchedule ? 7 : 12 }} mb-0">
                                    <label for="d-copy">Copy</label>
                                    <select id="d-copy" name="copy_from" class="form-control{{ $err('copy_from') }}">
                                        <option value="">Choose…</option>
                                        @foreach($others as $o)
                                            <option value="{{ $o->id }}" @if((string) old('copy_from') === (string) $o->id) selected @endif>{{ $o->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @if($isSchedule)
                                    <div class="form-group col-md-5 mb-0">
                                        <label for="d-start">Week 1 starts on <span class="text-muted">(optional)</span></label>
                                        <input id="d-start" name="copy_start" type="date" class="form-control{{ $err('copy_start') }}" value="{{ old('copy_start') }}" aria-describedby="d-start-help">
                                        <small id="d-start-help" class="form-text text-muted">Every date moves by the same number of days.</small>
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if($isSchedule)
                            <div class="ad-choice__panel" data-panel="import" @if($source !== 'import') hidden @endif>
                                <div class="form-group">
                                    <label for="d-html">Page HTML</label>
                                    <textarea id="d-html" name="import_html" rows="7" class="form-control ad-log-path{{ $err('import_html') }}" placeholder="Open the page, choose View source, copy everything and paste it here.">{{ old('import_html') }}</textarea>
                                    @if($errors->has('import_html'))<div class="invalid-feedback">{{ $errors->first('import_html') }}</div>@endif
                                </div>
                                <div class="form-group mb-0" style="max-width:220px">
                                    <label for="d-year">Year of week 1</label>
                                    <input id="d-year" name="import_year" type="number" min="2015" max="2100" class="form-control{{ $err('import_year') }}" value="{{ old('import_year', date('Y')) }}">
                                    <small class="form-text text-muted">The page shows days and months only.</small>
                                </div>
                            </div>
                        @endif
                    </div>
                </section>
            </div>
            <div>
                <section class="ad-card ad-form-actions" aria-label="Create">
                    <div class="ad-card__body">
                        <button type="submit" class="btn btn-primary btn-block">Create draft</button>
                        <a href="{{ $Docs::adminUrl($k['key']) }}" class="btn btn-secondary btn-block">Cancel</a>
                    </div>
                </section>
            </div>
        </div>
    </form>
@endsection

@section('admin_js')
<script>
document.querySelectorAll('[data-source]').forEach(function (r) {
    r.addEventListener('change', function () {
        document.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== r.value; });
    });
});
</script>
@endsection
