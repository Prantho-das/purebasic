@extends('layouts.admin')
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Edit chapter',
        'sub' => ($data->subject_name ? str_replace('_', ' ', $data->subject_name) . ' · ' : '') . number_format($data->lectures) . ' ' . str_plural('lecture', $data->lectures),
    ])
        <a href="{{ $back }}" class="btn btn-secondary btn-sm">Back to chapters</a>
    @endcomponent
    @include('admin.inc.flash')
    <section class="ad-card" style="max-width: 760px">
        <div class="ad-card__body">
            <form action="{{ url('/admin/chapter/edit/' . $data->id) }}" method="post" class="ad-form">
                @csrf
                <input type="hidden" name="back" value="{{ $back }}">
                @include('admin.chapter._fields', ['data' => $data])
                <button type="submit" class="btn btn-primary">Save chapter</button>
                <a href="{{ $back }}" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </section>
@endsection
