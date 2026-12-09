@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Add menu item', 'crumbs' => ['Menu' => route('admin.menus.index'), 'New item' => null]])
    @endcomponent
    <form id="menu-form" method="POST" action="{{ route('admin.menus.store') }}">
        @csrf
        @include('admin.menus._form')
    </form>
</div>
@endsection
