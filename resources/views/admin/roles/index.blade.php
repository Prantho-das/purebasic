@extends('layouts.admin')
{{-- Admin roles. Super admin is built in (everything). Other roles hold view/manage permissions per module. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Roles',
        'sub' => (count($roles) + 1) . ' roles',
    ])
        <a href="{{ url('/admin/all/user') }}" class="btn btn-secondary btn-sm"><i class="fas fa-user-shield" aria-hidden="true"></i> Admin users</a>
        <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add role</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-card">
        <div class="ad-table-wrap">
            <table class="ad-table">
                <thead>
                <tr>
                    <th>Role</th>
                    <th class="text-right">Permissions</th>
                    <th class="text-right">Accounts</th>
                    <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        <span class="ad-cell-main">Super admin</span> @include('admin.components.chip', ['tone' => 'warning', 'label' => 'Built in'])
                        <div class="ad-cell-sub">Everything, including admin users, roles and bulk settlement. Can’t be changed.</div>
                    </td>
                    <td class="text-right tabular">All</td>
                    <td class="text-right tabular">{{ number_format($superCount) }}</td>
                    <td class="ad-col-actions"></td>
                </tr>
                @foreach($roles as $r)
                    <tr>
                        <td>
                            <span class="ad-cell-main">{{ $r->name }}</span>
                            @if($r->description)<div class="ad-cell-sub">{{ $r->description }}</div>@endif
                        </td>
                        <td class="text-right tabular">{{ number_format($r->perm_count) }} <span class="text-muted">of {{ $total }}</span></td>
                        <td class="text-right tabular">{{ number_format($r->user_count) }}</td>
                        <td class="ad-col-actions">
                            <a href="{{ route('admin.roles.edit', $r->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                            @if($r->user_count == 0)
                                <a data-post data-confirm="Delete the role “{{ $r->name }}”? Its permissions are kept in the activity log." data-confirm-label="Delete"
                                   href="{{ route('admin.roles.destroy', $r->id) }}" class="btn btn-secondary btn-sm">Delete</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
