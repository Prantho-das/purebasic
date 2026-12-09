@extends('layouts.admin')
{{-- Lectures: GET filters, current / archived tabs. Archive hides a lecture from students; restore brings it back. --}}
@php
    $base = array_filter(['q' => $q, 'subject' => $subject, 'batch' => $batch, 'chapter' => $chapter, 'show' => $nobatch ? 'nobatch' : null]);
    $link = function (array $extra) use ($base) { return url('/admin/lecture-sheet') . (($p = http_build_query(array_filter($extra + $base))) ? '?' . $p : ''); };
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Lectures',
        'sub' => number_format($counts->current ?? 0) . ' current' . (array_filter($base) ? ' (filtered)' : '') . ($chapterName ? ' · chapter: ' . $chapterName : ''),
    ])
        <a href="{{ url('/admin/add/lecture-sheet') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add lecture</a>
    @endcomponent

    @include('admin.inc.flash')

    <nav class="ad-tabs" aria-label="Lectures">
        <a href="{{ $link([]) }}" @if($tab === 'current') aria-current="page" @endif>Current <span class="ad-tabs__n">{{ number_format($counts->current ?? 0) }}</span></a>
        <a href="{{ $link(['tab' => 'archived']) }}" @if($tab === 'archived') aria-current="page" @endif>Archived <span class="ad-tabs__n">{{ number_format($counts->archived ?? 0) }}</span></a>
    </nav>

    @if($noYoutubeCount && $tab === 'current')
        <p class="ad-cell-sub mb-2"><i class="fas fa-exclamation-circle ad-warn-text" aria-hidden="true"></i>
            <a href="{{ url('/admin/edit/lecturesheetupdate') }}">{{ number_format($noYoutubeCount) }} {{ str_plural('lecture', $noYoutubeCount) }} without a YouTube id</a> — the app can't play them.</p>
    @endif
    @if($noBatchCount && !$nobatch && $tab === 'current')
        <p class="ad-cell-sub mb-2"><i class="fas fa-exclamation-circle ad-warn-text" aria-hidden="true"></i>
            <a href="{{ url('/admin/lecture-sheet') . '?show=nobatch' }}">{{ number_format($noBatchCount) }} {{ str_plural('lecture', $noBatchCount) }} in no batch</a> — students can't see them.</p>
    @endif

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/lecture-sheet') }}">
            @if($tab === 'archived')<input type="hidden" name="tab" value="archived">@endif
            @if($chapter)<input type="hidden" name="chapter" value="{{ $chapter }}">@endif
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Lecture</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="Title or ID">
            </div>
            <div class="ad-filters__field">
                <label for="f-subject">Subject</label>
                <select id="f-subject" name="subject" class="form-control">
                    <option value="">All subjects</option>
                    @foreach($subjects as $s)
                        <option value="{{ $s }}" @if($subject === $s) selected @endif>{{ str_replace('_', ' ', $s) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-batch">Batch</label>
                <select id="f-batch" name="batch" class="form-control">
                    <option value="">All batches</option>
                    @foreach($currentBatches as $b)
                        <option value="{{ $b->id }}" @if($batch == $b->id) selected @endif>{{ $b->plan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-show">Show</label>
                <select id="f-show" name="show" class="form-control">
                    <option value="">All</option>
                    <option value="nobatch" @if($nobatch) selected @endif>In no batch</option>
                </select>
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if(array_filter($base))<a href="{{ url('/admin/lecture-sheet') . ($tab === 'archived' ? '?tab=archived' : '') }}" class="btn btn-secondary">Clear</a>@endif
            </div>
        </form>

        @if($allsheet->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-play-circle', 'title' => $tab === 'archived' ? 'No archived lectures' : 'No lectures match'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Lecture</th>
                        <th>Subject · chapter</th>
                        <th>Batches</th>
                        <th>Content</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($allsheet as $l)
                        @php($lb = $lectureBatches[$l->id] ?? collect())
                        <tr>
                            <td>
                                <span class="ad-cell-main">{{ $l->title }}</span>
                                <div class="ad-cell-sub tabular">#{{ $l->id }}@if($l->member_type === 'free') · @include('admin.components.chip', ['tone' => 'info', 'label' => 'Free'])@endif</div>
                            </td>
                            <td>
                                {{ $l->category ? str_replace('_', ' ', $l->category) : '—' }}
                                <div class="ad-cell-sub">@if($l->chapter_name){{ $l->chapter_name }}@elseif($l->cp_id)<span class="ad-warn-text">Chapter #{{ $l->cp_id }} missing</span>@endif</div>
                            </td>
                            <td>
                                @if($lb->isEmpty())
                                    <span class="ad-warn-text">None</span>
                                @else
                                    @foreach($lb->take(2) as $m)
                                        <div class="ad-nowrap">{{ $batches[$m->membershipe_id] ?? 'Batch #' . $m->membershipe_id }}</div>
                                    @endforeach
                                    @if($lb->count() > 2)<div class="ad-cell-sub" title="{{ $lb->slice(2)->map(function ($m) use ($batches) { return $batches[$m->membershipe_id] ?? '#' . $m->membershipe_id; })->implode(', ') }}">+{{ $lb->count() - 2 }} more</div>@endif
                                @endif
                            </td>
                            <td class="ad-nowrap">
                                @if($l->youtube_video_id || $l->v_link)<span title="Video"><i class="fas fa-video" aria-hidden="true"></i><span class="sr-only">Video</span></span>@endif
                                @if($l->pdf)<span title="PDF" class="ml-1"><i class="fas fa-file-pdf" aria-hidden="true"></i><span class="sr-only">PDF</span></span>@endif
                                @if(!$l->youtube_video_id && !$l->v_link && !$l->pdf)<span class="ad-zero">—</span>@endif
                            </td>
                            <td class="ad-col-actions">
                                
                                    @if($tab === 'current')
                                        <a href="{{ url('/admin/edit/lecture-sheet/' . $l->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        <a data-post data-confirm="Archive “{{ $l->title }}”? Students will no longer see it. You can restore it later." data-confirm-label="Archive"
                                           href="{{ url('/admin/delete/lecture-sheet/' . $l->id) }}" class="btn btn-secondary btn-sm">Archive</a>
                                    @else
                                        <a href="{{ url('/admin/edit/lecture-sheet/' . $l->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        <a data-post href="{{ route('sheet.restore', $l->id) }}" class="btn btn-secondary btn-sm">Restore</a>
                                    @endif
                                                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($allsheet->hasPages())
            <div class="ad-pager">
                <span class="tabular">{{ number_format($allsheet->firstItem()) }}–{{ number_format($allsheet->lastItem()) }} of {{ number_format($allsheet->total()) }}</span>
                {{ $allsheet->links() }}
            </div>
        @endif
    </div>
@endsection
