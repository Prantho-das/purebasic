@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Add a homepage section', 'crumbs' => ['Homepage Sections' => route('admin.sections.index'), 'New section' => null],
        'subtitle' => 'Pick a type and give it a title. On the next screen you add its content (slides, mentors, books…).'])
    @endcomponent

    <form action="{{ route('admin.sections.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('admin.sections._form')
    </form>
</div>
@endsection
