@extends('layouts.admin')
@section('content')
    @component('admin.components.page-header', ['title' => 'Edit subject'])
        <a href="{{ url('/admin/all/subject') }}" class="btn btn-secondary btn-sm">Back to subjects</a>
    @endcomponent
    @include('admin.inc.flash')
    <section class="ad-card" style="max-width: 760px">
        <div class="ad-card__body">
            @include('admin.subject._form', ['data' => $data])
        </div>
    </section>
@endsection
