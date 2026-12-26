@extends('layouts.admin')
{{-- Admin → Website content → Static pages: HTML pages published at /{slug}. --}}
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Static pages', 'subtitle' => 'Paste HTML, choose an address, publish. The page goes live at that address straight away.', 'crumbs' => ['Static pages' => null]])
        @slot('actions')
            <a href="{{ route('admin.static-pages.create') }}" class="btn btn-primary"><i class="fas fa-plus" aria-hidden="true"></i> New static page</a>
        @endslot
    @endcomponent

    <div class="cms-card p-0">
        @if($pages->isEmpty())
            <div class="sp-empty">
                <span class="cms-tile-icon"><i class="fas fa-code" aria-hidden="true"></i></span>
                <h2>No static pages yet</h2>
                <p>Paste the HTML of a landing page, offer or notice, and it gets its own address on the site, e.g. {{ url('/offer-2027') }}.</p>
                <a href="{{ route('admin.static-pages.create') }}" class="btn btn-primary"><i class="fas fa-plus" aria-hidden="true"></i> New static page</a>
            </div>
        @else
            <div class="cms-table-wrap">
                <table class="cms-table">
                    <thead>
                    <tr><th>Page</th><th>Layout</th><th>Updated</th><th class="text-right"><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                    @foreach($pages as $p)
                        @php $url = \App\Support\StaticPages::url($p->slug); @endphp
                        <tr>
                            <td style="max-width:420px">
                                <a href="{{ route('admin.static-pages.edit', $p->id) }}" class="sp-title">{{ $p->title }}</a>
                                @if((int) $p->status)
                                    <span class="cms-badge cms-badge-live">Published</span>
                                @else
                                    <span class="cms-badge cms-badge-hidden">Draft</span>
                                @endif
                                <div><a href="{{ $url }}" target="_blank" rel="noopener" class="sp-url">/{{ $p->slug }} <i class="fas fa-external-link-alt" aria-hidden="true"></i></a></div>
                            </td>
                            <td class="text-nowrap">{{ $p->layout === 'site' ? 'Inside the website' : 'Full page' }}<div class="sp-sub">{{ number_format(($p->size ?: 0) / 1024, 1) }} KB</div></td>
                            <td class="text-nowrap">{{ \Carbon\Carbon::parse($p->updated_at)->diffForHumans() }}@if($p->updated_by_name)<div class="sp-sub">by {{ $p->updated_by_name }}</div>@endif</td>
                            <td class="text-right text-nowrap">
                                <a href="{{ route('admin.static-pages.edit', $p->id) }}" class="btn btn-light btn-sm"><i class="fas fa-pen" aria-hidden="true"></i> Edit</a>
                                <a href="{{ $url }}" target="_blank" rel="noopener" class="btn btn-light btn-sm"><i class="fas fa-eye" aria-hidden="true"></i> {{ (int) $p->status ? 'View' : 'Preview' }}</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
<style>
    .sp-title { font-weight: 600; color: var(--cms-text); margin-right: 6px; }
    .sp-url { font-size: 12.5px; color: var(--cms-muted); font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
    .sp-url i { font-size: 10px; }
    .sp-sub { font-size: 12.5px; color: var(--cms-muted); }
    .sp-empty { text-align: center; padding: 48px 20px; }
    .sp-empty .cms-tile-icon { margin: 0 auto 12px; }
    .sp-empty h2 { font-size: 16px; font-weight: 650; color: var(--cms-text); }
    .sp-empty p { color: var(--cms-muted); max-width: 460px; margin: 0 auto 16px; }
</style>
@endsection
