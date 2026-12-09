@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Add review', 'crumbs' => ['Reviews' => url('/admin/all/review'), 'New review' => null]])
    @endcomponent
    <form action="{{ url('/admin/upload/review') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('admin.review._form')
    </form>
</div>
@endsection
