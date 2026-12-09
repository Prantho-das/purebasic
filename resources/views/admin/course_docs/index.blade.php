@extends('layouts.admin')
{{-- Class schedules / course content: documents published as pages that course cards link to. --}}
@php
    $Docs = \App\Services\Admin\CourseDocuments::class;
    $day = function ($d) { return $d ? \Carbon\Carbon::parse($d)->format('j M Y') : null; };
@endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => $k['plural'],
        'sub' => count($docs) . ' ' . str_plural($k['key'] === 'schedule' ? 'schedule' : 'document', count($docs)) . ' · course cards link to them as their ' . $k['card_label'],
    ])
        <a href="{{ $Docs::adminUrl($k['key'], 'create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> New {{ strtolower($k['label']) }}</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-card">
        @if($q !== '' || count($docs) > 8)
            <form class="ad-filters" method="get" action="{{ $Docs::adminUrl($k['key']) }}">
                <div class="ad-filters__field ad-filters__field--grow">
                    <label for="f-q">Search</label>
                    <input id="f-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="Title">
                </div>
                <div class="ad-filters__actions">
                    <button type="submit" class="btn btn-primary">Apply</button>
                    @if($q !== '')<a href="{{ $Docs::adminUrl($k['key']) }}" class="btn btn-secondary">Clear</a>@endif
                </div>
            </form>
        @endif

        @if($docs->isEmpty())
            @include('admin.components.empty-state', ['icon' => $k['icon'], 'title' => $q !== '' ? 'Nothing matches' : 'No ' . strtolower($k['plural']) . ' yet',
                'text' => $q !== '' ? null : ($k['key'] === 'schedule' ? 'Build one week by week, copy an earlier one with new dates, or import a schedule page you already have.' : 'Build it in sections, or just add a Google Drive link.')])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>{{ $k['label'] }}</th>
                        <th>{{ $k['key'] === 'schedule' ? 'Dates' : 'Contains' }}</th>
                        <th>Used by</th>
                        <th>Updated</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($docs as $d)
                        <tr>
                            <td style="max-width:380px">
                                <a href="{{ $Docs::adminUrl($k['key'], $d->id . '/edit') }}" class="ad-cell-main">{{ $d->title }}</a>
                                @if((int) $d->status)
                                    @include('admin.components.chip', ['tone' => 'success', 'label' => 'Published'])
                                @else
                                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Draft'])
                                @endif
                                <div class="ad-cell-sub ad-log-path">/{{ $k['public'] }}/{{ $d->slug }}</div>
                            </td>
                            <td class="ad-nowrap">
                                {{ $d->item_count }} {{ strtolower($d->item_count == 1 ? $k['item'] : $k['items']) }}
                                @if($k['key'] === 'schedule' && $d->first_day)
                                    <div class="ad-cell-sub tabular">{{ $day($d->first_day) }} – {{ $day($d->last_day) }}</div>
                                @endif
                                @if($d->drive_url)
                                    <div class="ad-cell-sub"><i class="fab fa-google-drive" aria-hidden="true"></i> Google Drive {{ $Docs::driveType($d->drive_url) === 'folder' ? 'folder' : 'file' }}</div>
                                @endif
                            </td>
                            <td style="max-width:280px">
                                @if($d->cards->isEmpty())
                                    <span class="text-muted">No course card</span>
                                @else
                                    {{ $d->cards->count() }} {{ str_plural('card', $d->cards->count()) }}
                                    <div class="ad-cell-sub">{{ \Illuminate\Support\Str::limit($d->cards->pluck('title')->implode(', '), 90) }}</div>
                                @endif
                            </td>
                            <td class="ad-nowrap">
                                {{ \Carbon\Carbon::parse($d->updated_at)->format('j M Y') }}
                                @if($d->updated_by_name)<div class="ad-cell-sub">{{ $d->updated_by_name }}</div>@endif
                            </td>
                            <td class="ad-col-actions">
                                <a href="{{ $Docs::publicUrl($d) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">{{ (int) $d->status ? 'Open page' : 'Preview' }}</a>
                                <a href="{{ $Docs::adminUrl($k['key'], $d->id . '/edit') }}" class="btn btn-secondary btn-sm">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
