@extends('layouts.admin')
{{-- Add / edit a lecture (LectureSheetController). Students see a lecture through the batches it is in; repeat batches can borrow a root batch's lectures (course card). --}}
@php
    $editing = $lecture->exists;
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback d-block">' . e($errors->first($f)) . '</div>' : ''; };
    $v = function ($f) use ($lecture) { return old($f, $lecture->getOriginal($f) ?? $lecture->$f); };
    $subject = (string) $v('category');
    $chapter = (string) $v('cp_id');
    $picked = array_map('strval', $errors->any() ? (array) old('batch', []) : $linked);
    $free = $errors->any() ? (bool) old('free') : $lecture->member_type === 'free';
    $clinical = $errors->any() ? (bool) old('clinical_case') : (bool) $lecture->clinical_case;
    $yt = (string) $v('youtube_video_id');
    $serial = $v('video_id');
    $serial = $serial === null || $serial === '' ? '' : rtrim(rtrim(number_format((float) $serial, 2, '.', ''), '0'), '.');
    $byChapterSubject = $chapters->groupBy('cat_id');
    $subjectIds = $subjects->flip();
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $editing ? 'Edit lecture' : 'Add lecture',
        'sub' => $editing ? str_limit($lecture->title, 80) . ' · #' . $lecture->id : 'A video class with its notes, shown to the students of the ticked batches',
    ])
        <a href="{{ url('/admin/lecture-sheet') }}" class="btn btn-secondary btn-sm">Back to lectures</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($editing && (int) $lecture->status === 0)
        <div class="alert alert-warning" role="status">This lecture is archived: students don't see it. You can still edit it, or restore it from the Archived tab.</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Please fix the highlighted {{ str_plural('field', $errors->count()) }}.</div>
    @endif

    <form method="post" action="{{ $editing ? url('/admin/update/lecture-sheet') : url('/admin/upload/lecture-sheet') }}" class="ad-form" novalidate>
        @csrf
        @if($editing)<input type="hidden" name="id" value="{{ $lecture->id }}">@endif
        <div class="ad-grid-main">
            <div>
                <section class="ad-card" aria-labelledby="sec-lecture">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-lecture">Lecture</h2></div>
                    <div class="ad-card__body">
                        <div class="form-group">
                            <label for="l-title">Topic</label>
                            <input id="l-title" name="title" type="text" maxlength="255" required class="form-control{{ $err('title') }}" value="{{ $v('title') }}">
                            {!! $msg('title') !!}
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-5">
                                <label for="l-subject">Subject</label>
                                <select id="l-subject" name="category" class="form-control{{ $err('category') }}" data-subject>
                                    <option value="">Choose a subject</option>
                                    @foreach($subjects as $id => $name)
                                        <option value="{{ $name }}" data-id="{{ $id }}" @if($subject === $name) selected @endif>{{ str_replace('_', ' ', $name) }}</option>
                                    @endforeach
                                </select>
                                {!! $msg('category') !!}
                            </div>
                            <div class="form-group col-md-5">
                                <label for="l-chapter">Chapter</label>
                                <select id="l-chapter" name="cp_id" class="form-control{{ $err('cp_id') }}" data-chapter>
                                    <option value="">Choose a chapter</option>
                                    @foreach($byChapterSubject as $catId => $list)
                                        <optgroup label="{{ str_replace('_', ' ', $subjects[$catId] ?? 'Other') }}" data-subject-id="{{ $catId }}">
                                            @foreach($list as $c)
                                                <option value="{{ $c->id }}" @if($chapter === (string) $c->id) selected @endif>{{ $c->name }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <div class="form-check mt-1">
                                    <input class="form-check-input" type="checkbox" id="l-allch" data-all-chapters>
                                    <label class="form-check-label ad-cell-sub" for="l-allch">Show chapters of all subjects</label>
                                </div>
                                {!! $msg('cp_id') !!}
                            </div>
                            <div class="form-group col-md-2">
                                <label for="l-serial">Order</label>
                                <input id="l-serial" name="video_id" type="text" inputmode="decimal" class="form-control{{ $err('video_id') }}" value="{{ old('video_id', $serial) }}" aria-describedby="l-serial-help">
                                <small id="l-serial-help" class="form-text text-muted">Blank: last in the chapter.</small>
                                {!! $msg('video_id') !!}
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-7 mb-md-0">
                                <label for="l-yt">YouTube video</label>
                                <input id="l-yt" name="youtube_video_id" type="text" maxlength="200" class="form-control{{ $err('youtube_video_id') }}" value="{{ $yt }}" placeholder="Paste the YouTube address or video id" data-yt>
                                <small class="form-text text-muted">The website and the app play this video.</small>
                                {!! $msg('youtube_video_id') !!}
                            </div>
                            <div class="form-group col-md-5 mb-0">
                                <div class="ad-yt-preview" data-yt-preview>
                                    @if(preg_match('/^[A-Za-z0-9_-]{11}$/', $yt))
                                        <img src="https://i.ytimg.com/vi/{{ $yt }}/mqdefault.jpg" alt="Video thumbnail" loading="lazy">
                                    @else
                                        <span class="ad-cell-sub">No video</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-files">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-files">Notes and files <span class="text-muted">(optional)</span></h2></div>
                    <div class="ad-card__body">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="l-links">Lecture note</label>
                                <input id="l-links" name="links" type="text" inputmode="url" maxlength="255" class="form-control{{ $err('links') }}" value="{{ $v('links') }}" placeholder="https://">
                                {!! $msg('links') !!}
                            </div>
                            <div class="form-group col-md-6">
                                <label for="l-vlink">Lecture PDF</label>
                                <input id="l-vlink" name="v_link" type="text" inputmode="url" maxlength="255" class="form-control{{ $err('v_link') }}" value="{{ $v('v_link') }}" placeholder="https://">
                                {!! $msg('v_link') !!}
                            </div>
                            <div class="form-group col-md-6 mb-md-0">
                                <label for="l-pdf">Extra note</label>
                                <input id="l-pdf" name="pdf" type="text" inputmode="url" maxlength="100" class="form-control{{ $err('pdf') }}" value="{{ $v('pdf') }}" placeholder="https://">
                                {!! $msg('pdf') !!}
                            </div>
                            <div class="form-group col-md-6 mb-0">
                                <label for="l-date">Class date and time</label>
                                <input id="l-date" name="date_time" type="text" maxlength="255" class="form-control{{ $err('date_time') }}" value="{{ $v('date_time') }}" placeholder="dd/mm/yyyy, 9:00 PM" data-picker="datetime">
                                {!! $msg('date_time') !!}
                            </div>
                        </div>
                        <p class="ad-cell-sub mb-0 mt-3">Each filled link shows as a button beside the lecture. Google Drive links work.</p>
                    </div>
                </section>

                <section class="ad-card" aria-labelledby="sec-batches">
                    <div class="ad-card__head"><h2 class="ad-card__title" id="sec-batches">Batches</h2></div>
                    <div class="ad-card__body">
                        <div class="ad-check-list{{ $errors->has('batch') ? ' is-invalid' : '' }}" data-batch-list role="group" aria-label="Batches">
                            <input type="search" class="form-control form-control-sm mb-2" placeholder="Filter batches" aria-label="Filter batches" data-batch-filter>
                            @foreach($batches->sortBy(function ($b) use ($picked) { return (in_array((string) $b->id, $picked, true) ? '0' : '1') . sprintf('%010d', 999999999 - $b->id); }) as $b)
                                <div class="form-check" data-batch-name="{{ strtolower($b->plan) }}">
                                    <input class="form-check-input" type="checkbox" name="batch[]" value="{{ $b->id }}" id="l-b{{ $b->id }}" @if(in_array((string) $b->id, $picked, true)) checked @endif>
                                    <label class="form-check-label" for="l-b{{ $b->id }}">{{ $b->plan }} <span class="text-muted">#{{ $b->id }}{{ $b->status ? '' : ' · archived' }}</span></label>
                                </div>
                            @endforeach
                        </div>
                        {!! $msg('batch') !!}
                        <p class="ad-cell-sub mb-0 mt-2"><span data-batch-count>{{ count($picked) }}</span> ticked. Repeat batches that take lessons from a root batch (set on the course card) don't need to be ticked.</p>
                    </div>
                </section>
            </div>

            <aside>
                <section class="ad-card">
                    <div class="ad-card__body">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="free" value="1" id="l-free" @if($free) checked @endif>
                            <label class="form-check-label" for="l-free"><strong>Free lecture</strong></label>
                        </div>
                        <p class="ad-cell-sub mb-3">Listed among the free lectures, open without a subscription.</p>

                        <div class="form-group">
                            <label for="l-quiz">Quiz <span class="text-muted">(optional)</span></label>
                            <input id="l-quiz" name="isExam" type="text" inputmode="numeric" maxlength="3" class="form-control{{ $err('isExam') }}" value="{{ $v('isExam') }}" placeholder="Exam number" aria-describedby="l-quiz-help">
                            <small id="l-quiz-help" class="form-text text-muted">
                                @if($quiz)
                                    Linked: <a href="{{ url('/admin/edit/modeltest/' . $quiz->id) }}">{{ str_limit($quiz->name, 40) }}</a>{{ $quiz->status ? '' : ' (hidden)' }}
                                @else
                                    The number of an exam (see Exams) shows a Quiz button on the lecture.
                                @endif
                            </small>
                            {!! $msg('isExam') !!}
                        </div>

                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="clinical_case" value="1" id="l-cc" @if($clinical) checked @endif data-clinical>
                            <label class="form-check-label" for="l-cc"><strong>Paid clinical case</strong></label>
                        </div>
                        <div class="form-group mb-3" data-price @unless($clinical) hidden @endunless>
                            <label for="l-price" class="sr-only">Price</label>
                            <div class="input-group">
                                <input id="l-price" name="price" type="text" inputmode="numeric" class="form-control{{ $err('price') }}" value="{{ $v('price') }}" placeholder="Price">
                                <div class="input-group-append"><span class="input-group-text">Taka</span></div>
                            </div>
                            {!! $msg('price') !!}
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Save' : 'Add lecture' }}</button>
                    </div>
                </section>
                @if($editing)
                    <section class="ad-card">
                        <div class="ad-card__body">
                            <p class="ad-cell-sub mb-1">Added</p>
                            <p class="mb-2">{{ optional($lecture->created_at)->format('j M Y') ?: '—' }}</p>
                            <p class="ad-cell-sub mb-1">Last changed</p>
                            <p class="mb-0">{{ optional($lecture->updated_at)->format('j M Y, g:i a') ?: '—' }}</p>
                        </div>
                    </section>
                @endif
            </aside>
        </div>
    </form>

    {{-- Uploaded video (App\Support\LectureVideo): sent in pieces, outside the form above --}}
    @php($LV = \App\Support\LectureVideo::class)
    <section class="ad-card mt-3" aria-labelledby="sec-upload" id="video-upload">
        <div class="ad-card__head"><h2 class="ad-card__title" id="sec-upload">Uploaded video <span class="text-muted">(optional)</span></h2></div>
        <div class="ad-card__body">
            @if(!$editing)
                <p class="ad-cell-sub mb-0">Save the lecture first; then you can upload a video file here.</p>
            @elseif(!$LV::ready())
                <p class="ad-cell-sub mb-0">Uploading videos needs the latest database migration (2026_12_30_000004). Run php artisan migrate on the server.</p>
            @else
                @if($LV::hasFile($lecture))
                    <div class="lv-current">
                        <video controls preload="metadata" controlsList="nodownload" src="{{ $LV::streamUrl($lecture) }}"></video>
                        <div>
                            <strong>{{ $lecture->video_file_name }}</strong>
                            <div class="ad-cell-sub">{{ $LV::sizeText($lecture->video_file_size) }} · uploaded {{ \Carbon\Carbon::parse($lecture->video_uploaded_at)->format('j M Y, g:i A') }}</div>
                            <p class="ad-cell-sub mt-2 mb-2">Students see this video instead of the YouTube one, with the same player, watermark and progress.</p>
                            <form method="post" action="{{ route('admin.lecture.video.remove', $lecture->id) }}" class="d-inline"
                                  data-confirm="Remove the uploaded video? {{ $LV::youtubeId($lecture) ? 'Students will see the YouTube video again.' : 'This lecture will have no video.' }}" data-confirm-label="Remove">
                                @csrf<button type="submit" class="btn btn-outline-danger btn-sm">Remove video</button>
                            </form>
                        </div>
                    </div>
                    <hr>
                    <p class="ad-cell-sub">Upload another file to replace it.</p>
                @elseif(!empty($lecture->video_file))
                    <div class="alert alert-warning">The uploaded file of this lecture is missing on the server, so students see the YouTube video. Upload it again.</div>
                @else
                    <p class="ad-cell-sub">Instead of YouTube, students can watch a video file you upload. It plays in the same player with the watermark, is not public, and can't be opened by a link from outside.</p>
                @endif
                <div class="lv-upload" data-lv-upload data-url="{{ route('admin.lecture.video.upload', $lecture->id) }}"
                     data-piece="{{ $LV::piece() }}" data-max="{{ $LV::MAX_BYTES }}" data-lecture="{{ $lecture->id }}">
                    <label class="btn btn-secondary btn-sm mb-0" for="lv-file"><i class="fas fa-upload" aria-hidden="true"></i> Choose video file</label>
                    <input type="file" id="lv-file" accept="video/mp4,video/webm,.mp4,.m4v,.webm" hidden data-lv-file>
                    <small class="form-text text-muted">MP4 (H.264 video, AAC sound) plays on every phone and browser; WebM also works. Up to {{ $LV::sizeText($LV::MAX_BYTES) }}.
                        Keep this page open while it uploads; if the connection drops, choose the same file again to carry on.</small>
                    <div class="lv-progress" data-lv-progress hidden>
                        <div class="lv-bar"><span data-lv-fill></span></div>
                        <div class="d-flex justify-content-between flex-wrap mt-1" style="gap:8px">
                            <span class="tabular" data-lv-text>0%</span>
                            <button type="button" class="btn btn-link btn-sm p-0" data-lv-cancel>Cancel</button>
                        </div>
                    </div>
                    <div class="alert mt-2 mb-0" data-lv-msg hidden role="status"></div>
                </div>
            @endif
        </div>
    </section>
    <style>
        .lv-current { display: flex; gap: 16px; align-items: flex-start; flex-wrap: wrap; }
        .lv-current video { width: 320px; max-width: 100%; border-radius: 8px; background: #000; }
        .lv-bar { height: 10px; background: #eef2f6; border-radius: 99px; overflow: hidden; margin-top: 10px; }
        .lv-bar span { display: block; height: 100%; width: 0; background: #0378a6; transition: width .2s; }
    </style>

    @if($editing && (int) $lecture->status === 1)
        <form method="post" action="{{ url('/admin/delete/lecture-sheet/' . $lecture->id) }}" class="ad-danger-zone"
              data-confirm="Archive “{{ str_limit($lecture->title, 60) }}”? Students stop seeing it; you can restore it later." data-confirm-label="Archive">
            @csrf
            <button type="submit" class="btn btn-link text-danger px-0">Archive this lecture</button>
        </form>
    @endif
@endsection

@section('admin_js')
<script>
(function () {
    // Chapters: show the chosen subject's chapters unless "all subjects" is ticked.
    var subject = document.querySelector('[data-subject]');
    var chapter = document.querySelector('[data-chapter]');
    var all = document.querySelector('[data-all-chapters]');
    function filterChapters() {
        var opt = subject.options[subject.selectedIndex];
        var id = opt ? opt.getAttribute('data-id') : null;
        var groups = chapter.querySelectorAll('optgroup');
        var hasOwn = !!chapter.querySelector('optgroup[data-subject-id="' + id + '"]');
        groups.forEach(function (g) {
            var show = all.checked || !id || !hasOwn || g.getAttribute('data-subject-id') === id || g.contains(chapter.options[chapter.selectedIndex]);
            g.hidden = !show;
            g.disabled = !show;
        });
    }
    subject.addEventListener('change', filterChapters);
    all.addEventListener('change', filterChapters);
    filterChapters();

    // YouTube preview from a pasted address or id.
    var yt = document.querySelector('[data-yt]');
    var preview = document.querySelector('[data-yt-preview]');
    yt.addEventListener('input', function () {
        var m = yt.value.match(/(?:youtube(?:-nocookie)?\.com\/(?:embed\/|watch\?v=|shorts\/|live\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
        var id = m ? m[1] : (/^[A-Za-z0-9_-]{11}$/.test(yt.value.trim()) ? yt.value.trim() : null);
        preview.innerHTML = id ? '<img alt="Video thumbnail" src="https://i.ytimg.com/vi/' + id + '/mqdefault.jpg">' : '<span class="ad-cell-sub">No video</span>';
    });

    // Batches: filter and count.
    var list = document.querySelector('[data-batch-list]');
    var filter = list.querySelector('[data-batch-filter]');
    var count = document.querySelector('[data-batch-count]');
    filter.addEventListener('input', function () {
        var q = filter.value.trim().toLowerCase();
        list.querySelectorAll('[data-batch-name]').forEach(function (row) { row.hidden = q !== '' && row.getAttribute('data-batch-name').indexOf(q) === -1; });
    });
    list.addEventListener('change', function () { count.textContent = list.querySelectorAll('input[type=checkbox]:checked').length; });

    var clinical = document.querySelector('[data-clinical]');
    var price = document.querySelector('[data-price]');
    clinical.addEventListener('change', function () { price.hidden = !clinical.checked; });
})();

// Video upload in pieces: each piece says where it starts; the server answers where to go on.
(function () {
    var box = document.querySelector('[data-lv-upload]');
    if (!box) return;
    var input = box.querySelector('[data-lv-file]'), wrap = box.querySelector('[data-lv-progress]'),
        fill = box.querySelector('[data-lv-fill]'), text = box.querySelector('[data-lv-text]'),
        msg = box.querySelector('[data-lv-msg]'), cancelBtn = box.querySelector('[data-lv-cancel]');
    var PIECE = parseInt(box.getAttribute('data-piece'), 10), MAX = parseFloat(box.getAttribute('data-max'));
    var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var busy = false, stop = false, xhr = null;

    function say(kind, t) { msg.hidden = false; msg.className = 'alert mt-2 mb-0 alert-' + kind; msg.textContent = t; }
    function mb(n) { return n >= 1073741824 ? (n / 1073741824).toFixed(2) + ' GB' : (n / 1048576).toFixed(1) + ' MB'; }
    // The same file always gets the same upload id, so choosing it again resumes.
    function uploadId(f) {
        var s = box.getAttribute('data-lecture') + '|' + f.name + '|' + f.size + '|' + f.lastModified, h1 = 0x811c9dc5, h2 = 0x1505;
        for (var i = 0; i < s.length; i++) { h1 = Math.imul(h1 ^ s.charCodeAt(i), 16777619) >>> 0; h2 = (Math.imul(h2, 33) + s.charCodeAt(i)) >>> 0; }
        return ('u' + h1.toString(36) + h2.toString(36) + f.size.toString(36) + 'xxxxxxxxxxxxxxxx').slice(0, 24).replace(/[^A-Za-z0-9]/g, 'x');
    }
    window.addEventListener('beforeunload', function (e) { if (busy) { e.preventDefault(); e.returnValue = ''; } });
    cancelBtn.addEventListener('click', function () { stop = true; if (xhr) xhr.abort(); });

    input.addEventListener('change', function () {
        var f = input.files[0];
        input.value = '';
        if (!f || busy) return;
        if (!/\.(mp4|m4v|webm)$/i.test(f.name)) { say('danger', 'Choose an MP4 or WebM video file.'); return; }
        if (f.size > MAX) { say('danger', 'The video can be at most ' + mb(MAX) + '. This one is ' + mb(f.size) + '.'); return; }
        var id = uploadId(f), offset = 0, tries = 0, started = Date.now(), startOffset = null;
        busy = true; stop = false; msg.hidden = true; wrap.hidden = false;

        function show() {
            var pct = Math.floor(offset * 100 / f.size);
            fill.style.width = pct + '%';
            var t = pct + '% · ' + mb(offset) + ' of ' + mb(f.size);
            if (startOffset !== null && offset > startOffset) {
                var rate = (offset - startOffset) / ((Date.now() - started) / 1000);
                var left = (f.size - offset) / rate;
                t += ' · about ' + (left > 90 ? Math.ceil(left / 60) + ' min' : Math.ceil(left) + ' s') + ' left';
            }
            text.textContent = t;
        }
        function next() {
            if (stop) { busy = false; wrap.hidden = true; say('warning', 'Upload stopped. Choose the same file again to carry on where it stopped.'); return; }
            var fd = new FormData();
            fd.append('upload', id); fd.append('offset', offset); fd.append('size', f.size); fd.append('name', f.name);
            fd.append('piece', f.slice(offset, Math.min(offset + PIECE, f.size)), 'piece');
            xhr = new XMLHttpRequest();
            xhr.open('POST', box.getAttribute('data-url'));
            xhr.setRequestHeader('X-CSRF-TOKEN', token);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.onload = function () {
                var r = {}; try { r = JSON.parse(xhr.responseText); } catch (e) {}
                if ((xhr.status === 200 || xhr.status === 409) && typeof r.offset === 'number') {
                    tries = 0; offset = r.offset;
                    if (startOffset === null) { startOffset = offset; started = Date.now(); }
                    show();
                    if (r.done) { busy = false; say('success', r.message + ' Reloading…'); setTimeout(function () { location.reload(); }, 1200); return; }
                    next(); return;
                }
                if (xhr.status === 419) { busy = false; say('danger', 'Your admin session ended. Reload the page, log in, and choose the file again to carry on.'); return; }
                if (r.error || (r.errors && Object.keys(r.errors).length)) { busy = false; wrap.hidden = true; say('danger', r.error || r.errors[Object.keys(r.errors)[0]][0]); return; }
                retry();
            };
            xhr.onerror = retry;
            xhr.onabort = function () { if (stop) next(); };
            xhr.send(fd);
        }
        function retry() {
            if (++tries > 8) { busy = false; say('danger', 'The connection keeps failing. Choose the same file again later to carry on.'); return; }
            text.textContent = 'Connection problem, trying again… (' + tries + ')';
            setTimeout(next, Math.min(30000, 2000 * tries));
        }
        show(); next();
    });
})();
</script>
@endsection
