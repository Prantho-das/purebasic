@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Edit mentor', 'crumbs' => ['Mentors' => url('/admin/all/mentors'), $data->name => null]])
    @endcomponent
    @if (!empty($usedIn))
        <div class="cms-help"><i class="fas fa-info-circle"></i>This mentor is shown on the homepage in: <strong>{{ implode(', ', $usedIn) }}</strong>. Changes appear there right away.</div>
    @endif
    <form action="{{ url('/admin/update/mentor', $data->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('admin.mentor._form')
    </form>
</div>
@endsection
