@extends('layouts.register')
@section('content')
{{-- Free lectures (/student/free_lecture). Text: Admin → CMS → Pages → Free learning. --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">
@include('website.partials.page_banner', ['title' => 'Free lectures'])
@include('website.partials.free_tracks', ['kind' => 'lectures', 'counts' => [1 => $batch_1, 2 => $batch_2, 3 => $batch_3]])
@endsection
