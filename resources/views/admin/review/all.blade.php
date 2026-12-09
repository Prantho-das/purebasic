@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Reviews', 'crumbs' => ['Reviews' => null],
        'subtitle' => 'Student reviews. To show them on the homepage, add them to a “Student Reviews” homepage section.'])
        @slot('actions')
            <a href="{{ url('/admin/add/review') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add review</a>
        @endslot
    @endcomponent

    <div class="cms-card flush">
        @if ($reviews->isEmpty())
            <div class="cms-empty">
                <div class="icon"><i class="fas fa-comment-dots"></i></div>
                <h3>No reviews yet</h3>
                <p>Add a review from a happy student.</p>
                <a href="{{ url('/admin/add/review') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add review</a>
            </div>
        @else
            <div class="cms-toolbar">
                <div class="cms-search">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" class="form-control" placeholder="Search by name or text" data-filter="#review-table" aria-label="Search reviews">
                </div>
                <span class="cms-count"><span data-count-for="#review-table">{{ $reviews->count() }}</span> of {{ $reviews->count() }} reviews</span>
            </div>
            <div class="cms-table-wrap">
                <table class="cms-table" id="review-table">
                    <thead><tr><th>Student</th><th>Review</th><th>On homepage</th><th>Added</th><th class="cms-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($reviews as $r)
                            @php $used = $usage[$r->id] ?? []; @endphp
                            <tr>
                                <td style="min-width:200px">
                                    <a href="{{ url('/admin/edit/review/' . $r->id) }}" class="cms-person" style="text-decoration:none">
                                        <span class="cms-avatar">
                                            {{ mb_strtoupper(mb_substr($r->name, 0, 1)) }}@if ($r->photo)<img src="{{ asset('uploads/review/' . $r->photo) }}" alt="" loading="lazy" onerror="this.remove()">@endif
                                        </span>
                                        <span class="strong">{{ $r->name }}</span>
                                    </a>
                                </td>
                                <td style="max-width:460px"><span class="d-block" style="display:-webkit-box!important;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">{{ strip_tags($r->review) }}</span></td>
                                <td>
                                    @if ($used)
                                        <span class="cms-badge cms-badge-live" title="{{ implode(', ', $used) }}"><i class="fas fa-circle"></i> Shown</span>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td class="muted" style="white-space:nowrap">{{ $r->created_at ? \Carbon\Carbon::parse($r->created_at)->format('d M Y') : '—' }}</td>
                                <td class="cms-col-actions">
                                    <div class="cms-actions">
                                        <a href="{{ url('/admin/edit/review/' . $r->id) }}" class="cms-icon-btn" title="Edit" aria-label="Edit review by {{ $r->name }}"><i class="fas fa-pen"></i></a>
                                        <form method="POST" action="{{ url('/admin/delete/review/' . $r->id) }}"
                                            data-confirm-title="Delete review?"
                                            data-confirm="The review by “{{ $r->name }}” will be permanently deleted{{ $used ? ' and removed from the homepage' : '' }}.">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="cms-icon-btn danger" title="Delete" aria-label="Delete review by {{ $r->name }}"><i class="fas fa-trash-alt"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@include('admin.inc.cms-filter')
@endsection
