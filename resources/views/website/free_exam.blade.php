@extends('layouts.register')
@section('content')
{{-- Free exams (/student/free_exam). Text: Admin → CMS → Pages → Free learning. --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=5">
@include('website.partials.page_banner', ['title' => 'Free exams'])
@include('website.partials.free_tracks', ['kind' => 'exams', 'counts' => [1 => $batch_1, 2 => $batch_2, 3 => $batch_3]])
@endsection
