@extends('layouts.admin')
{{-- Shown (403) when the signed-in admin's role doesn't include the page's permission. --}}
@php
    $what = 'this page';
    if ($need === 'super') {
        $what = 'pages for super admins';
    } elseif ($need) {
        list($mod, $level) = array_pad(explode('.', $need, 2), 2, '');
        foreach (\App\Support\AdminAccess::moduleGroups() as $g) {
            if (isset($g['modules'][$mod])) {
                $what = ($level === 'manage' ? 'changes in ' : '') . $g['modules'][$mod];
            }
        }
    }
@endphp
@section('content')
    <div class="ad-card">
        @include('admin.components.empty-state', [
            'icon' => 'fa-lock',
            'title' => isset($message) ? 'Not ready yet' : 'No access',
            'text' => isset($message) ? $message : 'Your role (' . \App\Support\AdminAccess::roleName(Auth::user()->role) . ') doesn’t include ' . $what . '. A super admin can change roles.',
        ])
        <p class="text-center mb-4"><a href="{{ url('/admin') }}" class="btn btn-secondary btn-sm">Go to the dashboard</a></p>
    </div>
@endsection
