@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Pages', 'subtitle' => 'Edit the text, photos and sections of your website pages.', 'crumbs' => ['Pages' => null]])
    @endcomponent

    @unless ($tableReady)
        <div class="cms-alert cms-alert-warning">
            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
            <div>The database is not up to date, so pages show their default content and can’t be saved yet.
                Run <code>php artisan migrate</code> on the server to finish setting up Pages.</div>
        </div>
    @endunless

    <div class="row">
        @foreach ($pages as $p)
            <div class="col-md-6 col-xl-4 d-flex">
                <div class="cms-card page-card w-100">
                    <div class="page-card-top">
                        <span class="cms-tile-icon"><i class="fas {{ $p['page']['icon'] ?? 'fa-file-alt' }}" aria-hidden="true"></i></span>
                        <div style="min-width:0">
                            <h2 class="page-card-title">{{ $p['page']['title'] }}</h2>
                            <a href="{{ url($p['page']['url']) }}" target="_blank" rel="noopener" class="page-card-url">{{ $p['page']['url'] }} <i class="fas fa-external-link-alt"></i></a>
                        </div>
                    </div>
                    <p class="page-card-desc">{{ $p['page']['description'] ?? '' }}</p>
                    <div class="cms-section-meta mb-3">
                        <span>{{ $p['sections'] }} sections</span>
                        @if ($p['hidden'])
                            <span class="cms-badge cms-badge-hidden"><i class="fas fa-eye-slash"></i> {{ $p['hidden'] }} hidden</span>
                        @endif
                        <span>{{ $p['updated'] ? 'Saved ' . $p['updated']->diffForHumans() : 'Showing default content' }}</span>
                    </div>
                    <div class="d-flex" style="gap:8px">
                        <a href="{{ route('admin.pages.edit', $p['slug']) }}" class="btn btn-primary"><i class="fas fa-pen"></i> Edit page</a>
                        <a href="{{ url($p['page']['url']) }}" target="_blank" rel="noopener" class="btn btn-light"><i class="fas fa-eye"></i> View</a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>
<style>
    .page-card { display: flex; flex-direction: column; }
    .page-card-top { display: flex; gap: 12px; align-items: center; margin-bottom: 12px; }
    .page-card-title { font-size: 16px; font-weight: 650; margin: 0; color: var(--cms-text); }
    .page-card-url { font-size: 12.5px; color: var(--cms-muted); }
    .page-card-url i { font-size: 10px; }
    .page-card-desc { color: var(--cms-muted); font-size: 13.5px; flex: 1; }
</style>
@endsection
