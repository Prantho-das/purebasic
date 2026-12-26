@extends('layouts.register')
{{-- A static page shown inside the site's menu and footer (layout "site"). The HTML comes from
     Admin → Website content → Static pages; admins write it, so it is shown as it is. --}}
@section('title', $page->title . ' · Pure Basic')
@section('head')
    @if($page->meta_description)<meta name="description" content="{{ $page->meta_description }}">@endif
    @if($preview)<meta name="robots" content="noindex, nofollow">@endif
@endsection
@section('content')
    @if($preview)
        <div style="background:#fffaeb;color:#b54708;border-bottom:1px solid #fedf89;font-size:14px;padding:8px;text-align:center">Draft preview: only admins can see this page.</div>
    @endif
    <main class="static-page">
        {!! $page->html !!}
    </main>
@endsection
