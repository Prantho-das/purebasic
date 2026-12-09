@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Edit review', 'crumbs' => ['Reviews' => url('/admin/all/review'), $data->name => null]])
    @endcomponent
    @if (!empty($usedIn))
        <div class="cms-help"><i class="fas fa-info-circle"></i>This review is shown on the homepage in: <strong>{{ implode(', ', $usedIn) }}</strong>. Saving updates it there too.</div>
    @endif
    <form action="{{ url('/admin/update/review/' . $data->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('admin.review._form')
    </form>
</div>
@endsection
