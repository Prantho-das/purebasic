@extends('layouts.admin')
{{-- Chapters: list (filter by subject, search) beside the add form. Archive hides a chapter from students; restore brings it back. --}}
@php
    $base = array_filter(['subject' => $subject, 'q' => $q]);
    $link = function (array $extra) use ($base) { return url('/admin/chapter/create') . (($p = http_build_query(array_filter($extra + $base))) ? '?' . $p : ''); };
    $num = function ($v) { return $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); };
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Chapters',
        'sub' => number_format($counts->current ?? 0) . ' current' . ($subject || $q !== '' ? ' (filtered)' : ''),
    ])
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-grid-main">
        <div>
            <nav class="ad-tabs" aria-label="Chapters">
                <a href="{{ $link([]) }}" @if($tab === 'current') aria-current="page" @endif>Current <span class="ad-tabs__n">{{ number_format($counts->current ?? 0) }}</span></a>
                <a href="{{ $link(['tab' => 'archived']) }}" @if($tab === 'archived') aria-current="page" @endif>Archived <span class="ad-tabs__n">{{ number_format($counts->archived ?? 0) }}</span></a>
            </nav>
            <div class="ad-card">
                <form class="ad-filters" method="get" action="{{ url('/admin/chapter/create') }}">
                    @if($tab === 'archived')<input type="hidden" name="tab" value="archived">@endif
                    <div class="ad-filters__field ad-filters__field--grow">
                        <label for="f-q">Chapter</label>
                        <input id="f-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="Name or ID">
                    </div>
                    <div class="ad-filters__field">
                        <label for="f-subject">Subject</label>
                        <select id="f-subject" name="subject" class="form-control">
                            <option value="">All subjects</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" @if($subject == $c->id) selected @endif>{{ str_replace('_', ' ', $c->name) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ad-filters__actions"><button type="submit" class="btn btn-primary">Apply</button></div>
                </form>

                @if($chapters->isEmpty())
                    @include('admin.components.empty-state', ['icon' => 'fa-list-ol', 'title' => $tab === 'archived' ? 'No archived chapters' : 'No chapters match'])
                @else
                    <div class="ad-table-wrap">
                        <table class="ad-table">
                            <thead>
                            <tr>
                                <th>Chapter</th>
                                <th>Subject</th>
                                <th class="num">Lectures</th>
                                <th class="num">Order</th>
                                <th class="num">QB order</th>
                                <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($chapters as $ch)
                                <tr>
                                    <td>
                                        <span class="ad-cell-main">{{ $ch->name }}</span>
                                        <div class="ad-cell-sub tabular">#{{ $ch->id }}@if($ch->literature) · {{ \Illuminate\Support\Str::limit($ch->literature, 60) }}@endif</div>
                                    </td>
                                    <td>{{ $ch->subject_name ? str_replace('_', ' ', $ch->subject_name) : '—' }}</td>
                                    <td class="num">
                                        @if($ch->lectures)<a href="{{ url('/admin/lecture-sheet') . '?chapter=' . $ch->id }}">{{ number_format($ch->lectures) }}</a>
                                        @else<span class="ad-zero">0</span>@endif
                                    </td>
                                    <td class="num">{{ $num($ch->serial) }}</td>
                                    <td class="num">{{ $num($ch->qb_serial) }}</td>
                                    <td class="ad-col-actions">
                                        
                                            @if($tab === 'current')
                                                <a href="{{ url('/admin/chapter/edit/' . $ch->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                                <a data-post data-confirm="Archive “{{ $ch->name }}”?{{ $ch->lectures ? ' Students will no longer see this chapter or reach its ' . $ch->lectures . ' lectures.' : '' }} You can restore it later." data-confirm-label="Archive"
                                                   href="{{ route('admin.chapter.archive', $ch->id) }}" class="btn btn-secondary btn-sm">Archive</a>
                                            @else
                                                <a data-post href="{{ route('admin.chapter.restore', $ch->id) }}" class="btn btn-secondary btn-sm">Restore</a>
                                            @endif
                                                                            </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if($chapters->hasPages())
                    <div class="ad-pager">
                        <span class="tabular">{{ number_format($chapters->firstItem()) }}–{{ number_format($chapters->lastItem()) }} of {{ number_format($chapters->total()) }}</span>
                        {{ $chapters->links() }}
                    </div>
                @endif
            </div>
        </div>

        <section class="ad-card" aria-labelledby="add-title">
            <div class="ad-card__head"><h2 class="ad-card__title" id="add-title">Add chapter</h2></div>
            <div class="ad-card__body">
                <form action="{{ url('/admin/chapter/create') }}" method="post" class="ad-form">
                    @csrf
                    <div class="form-group">
                        <label for="c-subject">Subject</label>
                        <select id="c-subject" name="cat_id" class="form-control {{ $errors->has('cat_id') ? 'is-invalid' : '' }}" required>
                            <option value="">Choose…</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" @if(old('cat_id', $subject) == $c->id) selected @endif>{{ str_replace('_', ' ', $c->name) }}</option>
                            @endforeach
                        </select>
                        @if($errors->has('cat_id'))<div class="invalid-feedback">{{ $errors->first('cat_id') }}</div>@endif
                    </div>
                    @include('admin.chapter._fields', ['data' => null])
                    <button type="submit" class="btn btn-primary">Add chapter</button>
                </form>
            </div>
        </section>
    </div>
@endsection
