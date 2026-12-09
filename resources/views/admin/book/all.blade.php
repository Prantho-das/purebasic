@extends('layouts.admin')
{{-- Books shown in homepage sections and menus. Deleting keeps the cover file and logs the row. --}}
@section('content')
    @component('admin.components.page-header', ['title' => 'Books', 'sub' => number_format($book->count()) . ' ' . str_plural('book', $book->count())])
        <a href="{{ url('/admin/add/book') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add book</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-card">
        @if($book->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-book-open', 'title' => 'No books yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>Cover</th><th>Title</th><th>Added</th><th class="ad-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                    @foreach($book as $data)
                        <tr>
                            <td style="width: 1%"><img class="ad-media-thumb ad-media-thumb--cover" alt="" loading="lazy" src="{{ $data->image_url }}"
                                     onerror="this.onerror=null;this.src='{{ asset('assets/images/placeholder.svg') }}'"></td>
                            <td>
                                @if($data->title)<span class="ad-cell-main">{{ $data->title }}</span>
                                @else<span class="ad-warn-text">No title yet</span> · <a href="{{ route('book.edit', $data->id) }}">Add title</a>@endif
                                <div class="ad-cell-sub tabular">#{{ $data->id }}</div>
                            </td>
                            <td class="tabular ad-nowrap">{{ $data->created_at ? \Carbon\Carbon::parse($data->created_at)->format('j M Y') : '—' }}</td>
                            <td class="ad-col-actions">
                                <a href="{{ url('/admin/view/book/' . $data->id) }}" class="btn btn-secondary btn-sm">View</a>
                                <a href="{{ route('book.edit', $data->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                <a data-post data-confirm="Delete “{{ $data->display_name }}”? Any homepage section or menu that uses it will lose it. The cover file is kept." data-confirm-label="Delete"
                                   href="{{ url('/admin/delete/book/' . $data->id) }}" class="btn btn-secondary btn-sm">Delete</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
