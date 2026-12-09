@extends('layouts.admin')
{{-- Admin accounts. Super admins only. Accounts are switched off, never deleted, so their history stays. --}}
@php
    $when = function ($t) { return $t ? \Carbon\Carbon::parse($t)->diffForHumans() : '—'; };
    $whenFull = function ($t) { return $t ? \Carbon\Carbon::parse($t)->format('j M Y, g:i a') : ''; };
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Admin users',
        'sub' => number_format($counts['active']) . ' active' . ($counts['off'] ? ' · ' . number_format($counts['off']) . ' switched off' : ''),
    ])
        <a href="{{ url('/admin/roles') }}" class="btn btn-secondary btn-sm"><i class="fas fa-key" aria-hidden="true"></i> Roles</a>
        <a href="{{ url('/admin/create/user') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add admin</a>
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    @if($hasDisabled)
        <nav class="ad-tabs" aria-label="Admin accounts">
            <a href="{{ url('/admin/all/user') }}" @if($tab === 'active') aria-current="page" @endif>Active <span class="ad-tabs__n">{{ number_format($counts['active']) }}</span></a>
            <a href="{{ url('/admin/all/user') . '?tab=off' }}" @if($tab === 'off') aria-current="page" @endif>Switched off <span class="ad-tabs__n">{{ number_format($counts['off']) }}</span></a>
        </nav>
    @endif

    <div class="ad-card">
        @if($users->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-user-shield', 'title' => $tab === 'off' ? 'No switched-off accounts' : 'No admin accounts'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Admin</th>
                        <th>Role</th>
                        <th>Last sign-in</th>
                        <th>Last activity</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($users as $u)
                        @php($role = \App\Support\AdminAccess::roleOf($u))
                        <tr>
                            <td>
                                <span class="ad-cell-main">{{ $u->name }}</span>
                                @if($u->id === Auth::id())@include('admin.components.chip', ['tone' => 'info', 'label' => 'You'])@endif
                                <div class="ad-cell-sub">{{ $u->email }}</div>
                            </td>
                            <td>
                                @if($u->disabled_at)
                                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Switched off'])
                                    <div class="ad-cell-sub">{{ \App\Support\AdminAccess::roleName($role) }}</div>
                                @elseif($role === \App\Support\AdminAccess::SUPER)
                                    @include('admin.components.chip', ['tone' => 'warning', 'label' => 'Super admin'])
                                @elseif(!\App\Support\AdminAccess::roleExists($role))
                                    @include('admin.components.chip', ['tone' => 'danger', 'label' => 'Missing role: ' . $role])
                                @else
                                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => \App\Support\AdminAccess::roleName($role)])
                                @endif
                            </td>
                            <td class="ad-nowrap" title="{{ $whenFull($last[$u->id]['login']) }}">{{ $when($last[$u->id]['login']) }}</td>
                            <td class="ad-nowrap" title="{{ $whenFull($last[$u->id]['activity']) }}">{{ $when($last[$u->id]['activity']) }}</td>
                            <td class="ad-col-actions">
                                <a href="{{ url('/admin/activity?user=' . $u->id) }}" class="btn btn-secondary btn-sm">Activity</a>
                                <a href="{{ url('/admin/view/user/' . $u->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                                @if($u->id !== Auth::id())
                                    @if($u->disabled_at)
                                        <a data-post href="{{ route('admin.users.enable', $u->id) }}" class="btn btn-secondary btn-sm">Switch on</a>
                                    @elseif($hasDisabled)
                                        <a data-post data-confirm="Switch off {{ $u->name }}? They are signed out and can’t sign in until switched on again. Their history stays." data-confirm-label="Switch off"
                                           href="{{ route('admin.users.disable', $u->id) }}" class="btn btn-secondary btn-sm">Switch off</a>
                                    @endif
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
