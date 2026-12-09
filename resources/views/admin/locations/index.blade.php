@extends('layouts.admin')
@section('content')
@include('admin.inc.cms-style')
@php $homeSection = \App\HomeSection::where('section_type', 'locations')->first(); @endphp
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Locations', 'crumbs' => ['Locations' => null],
        'subtitle' => 'Your branch list with Google Maps links.'])
    @endcomponent

    <div class="cms-alert cms-alert-info">
        <i class="fas fa-info-circle" aria-hidden="true"></i>
        <div>
            This list isn’t displayed on the website yet. The branches visitors see on the homepage are edited in the
            @if ($homeSection)
                <a href="{{ route('admin.sections.data-input', $homeSection->id) }}"><strong>{{ $homeSection->title }}</strong> homepage section</a>.
            @else
                <a href="{{ route('admin.sections.create', ['type' => 'locations']) }}">Branch Locations homepage section</a> (not created yet).
            @endif
        </div>
    </div>

    <div class="row">
        <div class="col-xl-8">
            <div class="cms-card flush">
                <div class="cms-card-head">
                    <h2 class="cms-card-title"><i class="fas fa-map-marker-alt"></i> Branches <span class="cms-count font-weight-normal">({{ $locations->count() }})</span></h2>
                </div>
                @if ($locations->isEmpty())
                    <div class="cms-empty">
                        <div class="icon"><i class="fas fa-map-marker-alt"></i></div>
                        <h3>No locations yet</h3>
                        <p>Add your first branch using the form.</p>
                    </div>
                @else
                    <div class="cms-table-wrap">
                        <table class="cms-table">
                            <thead><tr><th>Name</th><th>Google Maps link</th><th>Status</th><th>Homepage</th><th class="cms-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                            <tbody>
                                @foreach ($locations as $loc)
                                    @php $fid = 'loc-' . $loc->id; @endphp
                                    <tr>
                                        <td style="min-width:150px"><input form="{{ $fid }}" type="text" name="name" value="{{ $loc->name }}" class="form-control form-control-sm" required aria-label="Name"></td>
                                        <td style="min-width:240px">
                                            <div class="d-flex" style="gap:6px">
                                                <input form="{{ $fid }}" type="url" name="map_link" value="{{ $loc->map_link }}" class="form-control form-control-sm" required aria-label="Google Maps link">
                                                <a href="{{ $loc->map_link }}" target="_blank" rel="noopener" class="cms-icon-btn" title="Open in Google Maps" aria-label="Open {{ $loc->name }} in Google Maps"><i class="fas fa-external-link-alt"></i></a>
                                            </div>
                                        </td>
                                        <td>
                                            <select form="{{ $fid }}" name="status" class="form-control form-control-sm" aria-label="Status">
                                                <option value="active" {{ $loc->status === 'active' ? 'selected' : '' }}>Active</option>
                                                <option value="inactive" {{ $loc->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                            </select>
                                        </td>
                                        <td><label class="cms-check mb-0"><input form="{{ $fid }}" type="checkbox" name="is_homepage" value="1" {{ $loc->is_homepage ? 'checked' : '' }}> <span class="sr-only">Show on homepage</span></label></td>
                                        <td class="cms-col-actions">
                                            <div class="cms-actions">
                                                <form id="{{ $fid }}" method="POST" action="{{ route('admin.locations.update', $loc->id) }}">
                                                    @csrf @method('PUT')
                                                    <button type="submit" class="btn btn-sm btn-light"><i class="fas fa-check"></i> Save</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.locations.destroy', $loc->id) }}"
                                                    data-confirm-title="Delete location?" data-confirm="“{{ $loc->name }}” will be permanently deleted.">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="cms-icon-btn danger" title="Delete" aria-label="Delete {{ $loc->name }}"><i class="fas fa-trash-alt"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-xl-4">
            <div class="cms-card">
                <h2 class="cms-card-title"><i class="fas fa-plus"></i> Add location</h2>
                <form method="POST" action="{{ route('admin.locations.store') }}">
                    @csrf
                    <div class="cms-field">
                        <label for="new-name">Branch name <span class="cms-req">*</span></label>
                        <input type="text" id="new-name" name="name" value="{{ old('name') }}" class="form-control" placeholder="e.g. Uttara" required>
                    </div>
                    <div class="cms-field">
                        <label for="new-map">Google Maps link <span class="cms-req">*</span></label>
                        <input type="url" id="new-map" name="map_link" value="{{ old('map_link') }}" class="form-control" placeholder="https://maps.app.goo.gl/…" required>
                        <div class="cms-hint">In Google Maps: open the place, click <em>Share</em> → <em>Copy link</em>.</div>
                    </div>
                    <div class="cms-field">
                        <label for="new-status">Status</label>
                        <select id="new-status" name="status" class="form-control">
                            <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <label class="cms-check mb-3"><input type="checkbox" name="is_homepage" value="1" {{ old('is_homepage') ? 'checked' : '' }}><span>Mark for homepage</span></label>
                    <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-plus"></i> Add location</button>
                </form>
            </div>

            <div class="cms-card">
                <h2 class="cms-card-title"><i class="fas fa-heading"></i> Section title</h2>
                <form method="POST" action="{{ route('admin.locations.section-title-update') }}">
                    @csrf @method('PUT')
                    <div class="cms-field">
                        <input type="text" name="section_title" value="{{ old('section_title', $sectionTitle) }}" class="form-control" required aria-label="Section title">
                    </div>
                    <button type="submit" class="btn btn-light btn-block">Save title</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
