@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Section settings', 'crumbs' => ['Homepage Sections' => route('admin.sections.index'), $section->title => null],
        'subtitle' => 'Title, type, image and visibility. To change the slides, mentors, books etc. use Edit content.'])
        @slot('actions')
            <a href="{{ route('admin.sections.data-input', $section->id) }}" class="btn btn-primary"><i class="fas fa-pen"></i> Edit content</a>
        @endslot
    @endcomponent

    <form action="{{ route('admin.sections.update', $section->id) }}" method="POST" enctype="multipart/form-data">
        @csrf @method('PUT')
        @include('admin.sections._form')
    </form>
</div>
@endsection
