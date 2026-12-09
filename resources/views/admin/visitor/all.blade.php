@extends('layouts.admin')
{{-- Download links (stored in "visitors"). Archive hides a link from students; restore brings it back. --}}
@section('content')
    @component('admin.components.page-header', ['title' => 'Downloads', 'sub' => number_format($counts->current ?? 0) . ' current ' . str_plural('link', $counts->current ?? 0)])
        <a href="{{ url('/admin/books/add') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add link</a>
    @endcomponent

    @include('admin.inc.flash')

    <nav class="ad-tabs" aria-label="Downloads">
        <a href="{{ url('/admin/books') }}" @if($tab === 'current') aria-current="page" @endif>Current <span class="ad-tabs__n">{{ number_format($counts->current ?? 0) }}</span></a>
        <a href="{{ url('/admin/books') . '?tab=archived' }}" @if($tab === 'archived') aria-current="page" @endif>Archived <span class="ad-tabs__n">{{ number_format($counts->archived ?? 0) }}</span></a>
    </nav>

    <div class="ad-card">
        @if($books->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-download', 'title' => $tab === 'archived' ? 'No archived links' : 'No download links yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>Image</th><th>Name</th><th>Added</th><th class="ad-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                    @foreach($books as $d)
                        <tr>
                            <td style="width: 1%"><img class="ad-media-thumb" alt="" loading="lazy" src="{{ $d->image ? asset('uploads/user/' . $d->image) : asset('assets/images/placeholder.svg') }}"
                                     onerror="this.onerror=null;this.src='{{ asset('assets/images/placeholder.svg') }}'"></td>
                            <td>
                                <span class="ad-cell-main">{{ $d->name }}</span>
                                <div class="ad-cell-sub">@if($d->sl)No. {{ $d->sl }} · @endif
                                    @if($d->url)<a href="{{ $d->url }}" target="_blank" rel="noopener noreferrer">{{ parse_url($d->url, PHP_URL_HOST) ?: 'Open link' }} <i class="fas fa-external-link-alt" aria-hidden="true"></i></a>@else<span class="ad-warn-text">No link</span>@endif
                                </div>
                            </td>
                            <td class="tabular ad-nowrap">{{ $d->created_at ? \Carbon\Carbon::parse($d->created_at)->format('j M Y') : '—' }}</td>
                            <td class="ad-col-actions">
                                <a href="{{ route('downloads.edit', $d->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                @if($tab === 'current')
                                    <a data-post data-confirm="Archive “{{ $d->name }}”? Students will no longer see it. You can restore it later." data-confirm-label="Archive"
                                       href="{{ route('downloads.archive', $d->id) }}" class="btn btn-secondary btn-sm">Archive</a>
                                @else
                                    <a data-post href="{{ route('downloads.restore', $d->id) }}" class="btn btn-secondary btn-sm">Restore</a>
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
