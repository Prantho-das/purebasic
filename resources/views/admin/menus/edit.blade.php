@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Edit menu item', 'crumbs' => ['Menu' => route('admin.menus.index'), $menu->name => null]])
    @endcomponent
    <form id="menu-form" method="POST" action="{{ route('admin.menus.update', $menu->id) }}">
        @csrf @method('PUT')
        @include('admin.menus._form')
    </form>
</div>
@endsection
