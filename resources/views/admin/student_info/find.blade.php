@extends('layouts.admin')
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Search: ' . $q,
        'sub' => $items->total() . ' ' . str_plural('student', $items->total()) . ' by name, e-mail or mobile',
    ])
        <a href="{{ url('/admin/student_info') }}" class="btn btn-secondary btn-sm">All students</a>
    @endcomponent

    <div class="ad-card">
        @if($items->isEmpty())
            @include('admin.components.empty-state', [
                'icon' => 'fa-search',
                'title' => 'No students match "' . $q . '"',
                'text' => 'Try a student ID, at least 4 digits of the mobile number, or part of the name.',
            ])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th class="num">ID</th>
                        <th>Student</th>
                        <th>Mobile</th>
                        <th>Country</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($items as $s)
                        <tr>
                            <td class="num"><a href="{{ url('/admin/student_info/'.$s->id) }}">{{ $s->id }}</a></td>
                            <td>
                                <a class="ad-cell-main" href="{{ url('/admin/student_info/'.$s->id) }}">{{ $s->name }}</a>
                                <div class="ad-cell-sub">{{ $s->email }}</div>
                            </td>
                            <td class="tabular">{{ $s->mobile }}</td>
                            <td>{{ $s->country }}</td>
                            <td>
                                @if((string) $s->status === '0')
                                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Archived'])
                                @else
                                    @include('admin.components.chip', ['tone' => 'success', 'label' => 'Active'])
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div class="ad-pager">
                    <span>{{ $items->firstItem() }}–{{ $items->lastItem() }} of {{ $items->total() }}</span>
                    {{ $items->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
