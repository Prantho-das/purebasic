@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Homepage Sections', 'crumbs' => ['Homepage Sections' => null],
        'subtitle' => 'The homepage shows these sections from top to bottom. Use the arrows to reorder and the switch to show or hide a section.'])
        @slot('actions')
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn btn-light"><i class="fas fa-external-link-alt"></i> View homepage</a>
            <a href="{{ route('admin.sections.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add section</a>
        @endslot
    @endcomponent

    @if ($newVisible > 0 && $older->count() > 0)
        <div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap" style="gap:12px">
            <div>
                <strong>{{ $older->count() }} older {{ \Illuminate\Support\Str::plural('section', $older->count()) }} still showing</strong>
                below the new design: {{ $older->pluck('title')->implode(', ') }}.
            </div>
            <form method="POST" action="{{ route('admin.sections.hide-older') }}"
                data-confirm-title="Hide the older sections?"
                data-confirm="These {{ $older->count() }} sections will be hidden from the homepage: {{ $older->pluck('title')->implode(', ') }}.&#10;&#10;Nothing is deleted. Each one can be shown again with its Visible/Hidden switch.">
                @csrf
                <button type="submit" class="btn btn-warning btn-sm"><i class="fas fa-eye-slash"></i> Hide older sections</button>
            </form>
        </div>
    @endif

    <div class="cms-card flush">
        @forelse ($sections as $section)
            @php $info = $section->type_info; @endphp
            <div class="cms-section-row {{ $section->is_active ? '' : 'is-hidden' }}">
                <div class="cms-order">
                    <form method="POST" action="{{ route('admin.sections.move', $section->id) }}">
                        @csrf <input type="hidden" name="direction" value="up">
                        <button type="submit" title="Move up" aria-label="Move {{ $section->title }} up" {{ $loop->first ? 'disabled' : '' }}><i class="fas fa-chevron-up"></i></button>
                    </form>
                    <span>{{ $loop->iteration }}</span>
                    <form method="POST" action="{{ route('admin.sections.move', $section->id) }}">
                        @csrf <input type="hidden" name="direction" value="down">
                        <button type="submit" title="Move down" aria-label="Move {{ $section->title }} down" {{ $loop->last ? 'disabled' : '' }}><i class="fas fa-chevron-down"></i></button>
                    </form>
                </div>

                <div class="cms-section-main">
                    <span class="cms-tile-icon"><i class="fas {{ $info['icon'] }}" aria-hidden="true"></i></span>
                    <div style="min-width:0">
                        <div class="cms-section-title">{{ $section->title }}</div>
                        <div class="cms-section-meta">
                            <span class="cms-badge cms-badge-type">{{ $info['label'] }}</span>
                            @if ($section->item_count === 0)
                                <span class="cms-badge cms-badge-warn"><i class="fas fa-exclamation"></i> No content yet</span>
                            @else
                                <span>{{ $section->item_count }} {{ \Illuminate\Support\Str::plural($info['item'], $section->item_count) }}</span>
                            @endif
                            @if ($section->subtitle)
                                <span class="text-truncate" style="max-width:320px">{{ $section->subtitle }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="cms-section-actions">
                    <form method="POST" action="{{ route('admin.sections.toggle', $section->id) }}">
                        @csrf
                        <button type="submit" class="cms-switch {{ $section->is_active ? 'on' : '' }}"
                            title="{{ $section->is_active ? 'Click to hide from the homepage' : 'Click to show on the homepage' }}">
                            <i></i>{{ $section->is_active ? 'Visible' : 'Hidden' }}
                        </button>
                    </form>
                    <a href="{{ route('admin.sections.data-input', $section->id) }}" class="btn btn-sm btn-primary"><i class="fas fa-pen"></i> Edit content</a>
                    <a href="{{ route('admin.sections.edit', $section->id) }}" class="btn btn-sm btn-light" title="Title, subtitle, image and type"><i class="fas fa-sliders-h"></i> Settings</a>
                    <form method="POST" action="{{ route('admin.sections.destroy', $section->id) }}"
                        data-confirm-title="Delete this section?" data-confirm="“{{ $section->title }}” and all of its content will be permanently deleted.&#10;&#10;Tip: use the Visible/Hidden switch if you only want to hide it for now.">
                        @csrf @method('DELETE')
                        <button type="submit" class="cms-icon-btn danger" title="Delete section" aria-label="Delete {{ $section->title }}"><i class="fas fa-trash-alt"></i></button>
                    </form>
                </div>
            </div>
        @empty
            <div class="cms-empty">
                <div class="icon"><i class="fas fa-columns"></i></div>
                <h3>No homepage sections yet</h3>
                <p>Add a section to start building the homepage.</p>
                <a href="{{ route('admin.sections.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Add the first section</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
