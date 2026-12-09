@extends('layouts.admin')
{{-- Subjects. Lectures and chapters file under a subject by its name, so a subject in use can't be archived or renamed. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Subjects',
        'sub' => number_format($counts->current) . ' current · ' . number_format($counts->archived ?? 0) . ' archived',
    ])
        <a href="{{ url('/admin/add/subject') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add subject</a>
    @endcomponent

    @include('admin.inc.flash')

    <nav class="ad-tabs" aria-label="Subjects">
        <a href="{{ url('/admin/all/subject') }}" @if($tab === 'current') aria-current="page" @endif>Current <span class="ad-tabs__n">{{ number_format($counts->current) }}</span></a>
        <a href="{{ url('/admin/all/subject') . '?tab=archived' }}" @if($tab === 'archived') aria-current="page" @endif>Archived <span class="ad-tabs__n">{{ number_format($counts->archived ?? 0) }}</span></a>
    </nav>

    <div class="ad-card">
        @if($subject->isEmpty())
            @include('admin.components.empty-state', $tab === 'archived'
                ? ['icon' => 'fa-archive', 'title' => 'No archived subjects']
                : ['icon' => 'fa-book', 'title' => 'No subjects yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Subject</th>
                        <th class="num">Chapters</th>
                        <th class="num">Lectures</th>
                        <th class="num" title="Order on the website">Order</th>
                        <th class="num" title="Order in the question bank">QB order</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($subject as $s)
                        @php($inUse = $s->chapters + $s->lectures > 0)
                        <tr>
                            <td><span class="ad-cell-main">{{ str_replace('_', ' ', $s->name) }}</span>
                                @if($s->name !== str_replace('_', ' ', $s->name))<div class="ad-cell-sub">{{ $s->name }}</div>@endif</td>
                            <td class="num">
                                @if($s->chapters)<a href="{{ url('/admin/chapter/create') . '?subject=' . $s->id }}">{{ number_format($s->chapters) }}</a>
                                @else<span class="ad-zero">0</span>@endif
                            </td>
                            <td class="num">
                                @if($s->lectures)<a href="{{ url('/admin/lecture-sheet') . '?' . http_build_query(['subject' => $s->name]) }}">{{ number_format($s->lectures) }}</a>
                                @else<span class="ad-zero">0</span>@endif
                            </td>
                            <td class="num">{{ $s->serial !== null ? rtrim(rtrim(number_format($s->serial, 2), '0'), '.') : '—' }}</td>
                            <td class="num">{{ $s->qb_serial !== null ? rtrim(rtrim(number_format($s->qb_serial, 2), '0'), '.') : '—' }}</td>
                            <td class="ad-col-actions">
                                
                                    @if($tab === 'current')
                                        <a href="{{ url('/admin/edit/subject/' . $s->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        @if(!$inUse)
                                            <a data-post data-confirm="Archive “{{ $s->name }}”? It disappears from subject lists. You can restore it later." data-confirm-label="Archive"
                                               href="{{ url('/admin/delete/subject/' . $s->id) }}" class="btn btn-secondary btn-sm">Archive</a>
                                        @endif
                                    @else
                                        <a data-post href="{{ route('subject.restore', $s->id) }}" class="btn btn-secondary btn-sm">Restore</a>
                                    @endif
                                                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
