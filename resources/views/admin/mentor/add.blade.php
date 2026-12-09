@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Add mentor', 'crumbs' => ['Mentors' => url('/admin/all/mentors'), 'New mentor' => null]])
    @endcomponent
    <form action="{{ url('/admin/add/mentor') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('admin.mentor._form')
    </form>
</div>
@endsection
