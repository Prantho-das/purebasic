@extends('layouts.admin')
{{-- Add / edit a question-bank topic (QuestionBankController). Students browse the question bank by subject, chapter and topic. --}}
@php
    $editing = $topic->exists;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback">' . e($errors->first($f)) . '</div>' : ''; };
    $subject = (string) old('subject', $topic->subject_id !== null ? (int) $topic->subject_id : '');
    $chapter = (string) old('chapter', $topic->chapter_id !== null ? (int) $topic->chapter_id : '');
    $names = $subjects->pluck('name', 'id');
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit topic' : 'Add topic',
        'sub' => $editing ? $topic->name . ' · #' . $topic->id : 'A question-bank topic belongs to a subject and chapter',
    ])
        <a href="{{ url('/admin/question_bank') }}" class="btn btn-secondary btn-sm">Back to question bank</a>
        @if($editing)<a href="{{ url('/admin/question_bank_questions/' . $topic->id) }}" class="btn btn-primary btn-sm">Questions ({{ number_format($questions) }})</a>@endif
    @endcomponent

    @include('admin.inc.flash')
    @if($editing && (int) $topic->status !== 1)
        <div class="alert alert-warning" role="status">This topic is hidden from students. Show it again from the Hidden tab of the question bank.</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $editing ? url('/admin/update/question_bank_topic') : url('/admin/upload/question_bank_topic') }}" class="ad-form" novalidate>
        @csrf
        @if($editing)<input type="hidden" name="id" value="{{ $topic->id }}">@endif
        <input type="hidden" name="type" value="{{ old('type', $topic->type) }}">
        <div class="ad-grid-main">
            <section class="ad-card" aria-labelledby="sec-t">
                <div class="ad-card__head"><h2 class="ad-card__title" id="sec-t">Topic</h2></div>
                <div class="ad-card__body">
                    <div class="form-row">
                        <div class="form-group col-md-9">
                            <label for="t-name">Name</label>
                            <input id="t-name" name="name" type="text" maxlength="255" required class="form-control{{ $err('name') }}" value="{{ old('name', $topic->name) }}">
                            {!! $msg('name') !!}
                        </div>
                        <div class="form-group col-md-3">
                            <label for="t-serial">Order</label>
                            <input id="t-serial" name="serial" type="text" inputmode="numeric" class="form-control{{ $err('serial') }}" value="{{ old('serial', $topic->serial) }}">
                            {!! $msg('serial') !!}
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6 mb-0">
                            <label for="t-subject">Subject</label>
                            <select id="t-subject" name="subject" class="form-control{{ $err('subject') }}" data-subject>
                                <option value="">Choose a subject</option>
                                @foreach($subjects as $s)
                                    <option value="{{ $s->id }}" @if($subject === (string) $s->id) selected @endif>{{ str_replace('_', ' ', $s->name) }}</option>
                                @endforeach
                            </select>
                            {!! $msg('subject') !!}
                        </div>
                        <div class="form-group col-md-6 mb-0">
                            <label for="t-chapter">Chapter</label>
                            <select id="t-chapter" name="chapter" class="form-control{{ $err('chapter') }}" data-chapter>
                                <option value="">Choose a chapter</option>
                                @foreach($chapters->groupBy('cat_id') as $catId => $list)
                                    <optgroup label="{{ str_replace('_', ' ', $names[$catId] ?? 'Other') }}" data-subject-id="{{ $catId }}">
                                        @foreach($list as $c)
                                            <option value="{{ $c->id }}" @if($chapter === (string) $c->id) selected @endif>{{ $c->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            {!! $msg('chapter') !!}
                        </div>
                    </div>
                </div>
            </section>
            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        @if($editing)<p class="ad-cell-sub mb-3">Its {{ number_format($questions) }} {{ str_plural('question', $questions) }} follow a change of subject or chapter.</p>@endif
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save' : 'Add topic' }}</button>
                    </div>
                </section>
            </aside>
        </div>
    </form>
@endsection

@section('admin_js')
<script>
(function () {
    // Only the chosen subject's chapters are offered.
    var subject = document.querySelector('[data-subject]');
    var chapter = document.querySelector('[data-chapter]');
    function filter() {
        chapter.querySelectorAll('optgroup').forEach(function (g) {
            var show = !subject.value || g.getAttribute('data-subject-id') === subject.value;
            g.hidden = !show;
            g.disabled = !show;
        });
        var sel = chapter.options[chapter.selectedIndex];
        if (sel && sel.parentNode.disabled) { chapter.value = ''; }
    }
    subject.addEventListener('change', filter);
    filter();
})();
</script>
@endsection
