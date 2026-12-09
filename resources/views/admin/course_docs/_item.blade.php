{{-- One week (schedule) or section (content) in the editor. $i = form key ('__KEY__' in the template),
     $it = array of the item's fields, $n = its number (1-based; null in the template). --}}
@php
    $v = function ($f) use ($it) { return isset($it[$f]) ? $it[$f] : ''; };
    $id = 'it-' . $i;
    $isSchedule = $k['key'] === 'schedule';
    $hasExtra = trim(strip_tags((string) $v('body'))) !== '' || $v('link_url') !== '' || (!$isSchedule && $v('topics') !== '');
@endphp
<li class="ad-item" data-item>
    <div class="ad-item__head">
        <span class="ad-item__n" data-item-n>{{ $n ?: '' }}</span>
        <label class="sr-only" for="{{ $id }}-title">{{ $k['item'] }} title</label>
        <input id="{{ $id }}-title" name="items[{{ $i }}][title]" type="text" maxlength="200" class="form-control ad-item__title"
               value="{{ $v('title') }}" placeholder="{{ $k['item'] }} {{ $n ?: '' }}" data-item-title>
        <div class="ad-item__tools">
            <button type="button" class="ad-iconbtn" data-item-move="-1" title="Move up" aria-label="Move up"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
            <button type="button" class="ad-iconbtn" data-item-move="1" title="Move down" aria-label="Move down"><i class="fas fa-arrow-down" aria-hidden="true"></i></button>
            <button type="button" class="ad-iconbtn ad-iconbtn--danger" data-item-remove title="Remove" aria-label="Remove this {{ strtolower($k['item']) }}"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>
        </div>
    </div>

    @if($isSchedule)
        <div class="ad-item__grid">
            <div class="form-group">
                <label for="{{ $id }}-s">Starts</label>
                <input id="{{ $id }}-s" name="items[{{ $i }}][starts_on]" type="date" class="form-control" value="{{ $v('starts_on') }}" data-f="starts_on">
            </div>
            <div class="form-group">
                <label for="{{ $id }}-e">Ends</label>
                <input id="{{ $id }}-e" name="items[{{ $i }}][ends_on]" type="date" class="form-control" value="{{ $v('ends_on') }}" data-f="ends_on">
            </div>
            <div class="form-group">
                <label for="{{ $id }}-l">Live class</label>
                <input id="{{ $id }}-l" name="items[{{ $i }}][live_on]" type="date" class="form-control" value="{{ $v('live_on') }}" data-f="live_on">
            </div>
            <div class="form-group">
                <label for="{{ $id }}-x">Exam</label>
                <input id="{{ $id }}-x" name="items[{{ $i }}][exam_on]" type="date" class="form-control" value="{{ $v('exam_on') }}" data-f="exam_on">
            </div>
        </div>
        <div class="ad-item__grid ad-item__grid--topics">
            <div class="form-group">
                <label for="{{ $id }}-t">Topics <span class="text-muted">(one per line)</span></label>
                <textarea id="{{ $id }}-t" name="items[{{ $i }}][topics]" rows="{{ max(3, min(10, substr_count((string) $v('topics'), "\n") + 2)) }}" class="form-control">{{ $v('topics') }}</textarea>
            </div>
            <div>
                <div class="form-group">
                    <label for="{{ $id }}-v">Recorded videos</label>
                    <input id="{{ $id }}-v" name="items[{{ $i }}][videos]" type="number" min="0" max="100000" class="form-control" value="{{ $v('videos') }}">
                </div>
                <div class="form-group">
                    <label for="{{ $id }}-m">Minutes <span class="text-muted">(total)</span></label>
                    <input id="{{ $id }}-m" name="items[{{ $i }}][minutes]" type="number" min="0" max="100000" class="form-control" value="{{ $v('minutes') }}">
                </div>
            </div>
        </div>
    @else
        <div class="form-group">
            <label for="{{ $id }}-b">Text</label>
            <textarea id="{{ $id }}-b" name="items[{{ $i }}][body]" class="form-control" data-rich-text="160" placeholder="What this section covers">{{ $v('body') }}</textarea>
        </div>
    @endif

    <details class="ad-item__more" @if($hasExtra) open @endif data-item-more>
        <summary>{{ $isSchedule ? 'Note and link' : 'Topic list and link' }}</summary>
        @if($isSchedule)
            <div class="form-group">
                <label for="{{ $id }}-b">Note <span class="text-muted">(optional)</span></label>
                <textarea id="{{ $id }}-b" name="items[{{ $i }}][body]" class="form-control" data-rich-text-lazy="120" placeholder="e.g. The exam opens at 9 pm.">{{ $v('body') }}</textarea>
            </div>
        @else
            <div class="form-group">
                <label for="{{ $id }}-t">Topics <span class="text-muted">(optional, one per line)</span></label>
                <textarea id="{{ $id }}-t" name="items[{{ $i }}][topics]" rows="3" class="form-control">{{ $v('topics') }}</textarea>
            </div>
        @endif
        <div class="form-row">
            <div class="form-group col-md-8 mb-0">
                <label for="{{ $id }}-u">Link <span class="text-muted">(Google Drive file or folder, or any web page)</span></label>
                <input id="{{ $id }}-u" name="items[{{ $i }}][link_url]" type="url" maxlength="500" class="form-control" value="{{ $v('link_url') }}" placeholder="https://drive.google.com/…" data-drive-input>
                <small class="form-text" data-drive-hint></small>
            </div>
            <div class="form-group col-md-4 mb-0">
                <label for="{{ $id }}-ul">Button text <span class="text-muted">(optional)</span></label>
                <input id="{{ $id }}-ul" name="items[{{ $i }}][link_label]" type="text" maxlength="120" class="form-control" value="{{ $v('link_label') }}" placeholder="Open in Google Drive">
            </div>
        </div>
    </details>
</li>
