@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Mentors', 'crumbs' => ['Mentors' => null],
        'subtitle' => 'Mentor profiles. To show mentors on the homepage, add them to a “Mentors” homepage section.'])
        @slot('actions')
            <a href="{{ url('/admin/add/mentor') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add mentor</a>
        @endslot
    @endcomponent

    <div class="cms-card flush">
        @if ($mentors->isEmpty())
            <div class="cms-empty">
                <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
                <h3>No mentors yet</h3>
                <p>Add your first mentor profile.</p>
                <a href="{{ url('/admin/add/mentor') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add mentor</a>
            </div>
        @else
            <div class="cms-toolbar">
                <div class="cms-search">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" class="form-control" placeholder="Search by name or designation" data-filter="#mentor-table" aria-label="Search mentors">
                </div>
                <span class="cms-count"><span data-count-for="#mentor-table">{{ $mentors->count() }}</span> of {{ $mentors->count() }} mentors</span>
            </div>
            <div class="cms-table-wrap">
                <table class="cms-table" id="mentor-table">
                    <thead><tr><th>Mentor</th><th>On homepage</th><th>Added</th><th class="cms-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($mentors as $m)
                            @php $used = $usage[$m->id] ?? []; @endphp
                            <tr>
                                <td>
                                    <a href="{{ url('/admin/edit/mentor/' . $m->id) }}" class="cms-person" style="text-decoration:none">
                                        <span class="cms-avatar">
                                            {{ mb_strtoupper(mb_substr($m->name, 0, 1)) }}@if ($m->image)<img src="{{ asset('uploads/mentor/' . $m->image) }}" alt="" loading="lazy" onerror="this.remove()">@endif
                                        </span>
                                        <span style="min-width:0">
                                            <span class="strong d-block">{{ $m->name }}</span>
                                            <span class="muted d-block">{{ $m->designation }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td>
                                    @if ($used)
                                        <span class="cms-badge cms-badge-live" title="{{ implode(', ', $used) }}"><i class="fas fa-circle"></i> {{ count($used) === 1 ? $used[0] : count($used) . ' sections' }}</span>
                                    @else
                                        <span class="muted">—</span>
                                    @endif
                                </td>
                                <td class="muted">{{ $m->created_at ? \Carbon\Carbon::parse($m->created_at)->format('d M Y') : '—' }}</td>
                                <td class="cms-col-actions">
                                    <div class="cms-actions">
                                        <a href="{{ url('/admin/edit/mentor/' . $m->id) }}" class="cms-icon-btn" title="Edit" aria-label="Edit {{ $m->name }}"><i class="fas fa-pen"></i></a>
                                        <form method="POST" action="{{ url('/admin/delete/mentor/' . $m->id) }}"
                                            data-confirm-title="Delete mentor?" data-confirm="“{{ $m->name }}” and their photo will be permanently deleted.">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="cms-icon-btn danger" title="Delete" aria-label="Delete {{ $m->name }}"><i class="fas fa-trash-alt"></i></button>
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
