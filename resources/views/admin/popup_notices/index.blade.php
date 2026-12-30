@extends('layouts.admin')
{{-- Admin → Website content → Popup notice (App\Support\PopupNotice). --}}
@section('content')
@include('admin.inc.cms-style')
<div class="cms-page">
    @component('admin.inc.cms-header', ['title' => 'Popup notice', 'crumbs' => ['Popup notice' => null],
        'subtitle' => 'A picture that pops up on the homepage, a set number of times a day for each visitor.'])
        @slot('actions')
            <a href="{{ route('admin.popup-notices.create') }}" class="btn btn-primary"><i class="fas fa-plus" aria-hidden="true"></i> New popup notice</a>
        @endslot
    @endcomponent

    <div class="cms-help">
        @if($current)
            <strong>Showing now:</strong> “{{ $current->title }}”, up to {{ $current->times_per_day }} {{ str_plural('time', $current->times_per_day) }} a day per visitor.
            Only one popup shows at a time: the newest one that is on and within its dates.
        @else
            <strong>No popup is showing on the homepage right now.</strong> Only one shows at a time: the newest one that is on and within its dates.
        @endif
    </div>

    <div class="cms-card p-0">
        @if($popups->isEmpty())
            <div class="cms-empty py-5">
                <div class="icon"><i class="fas fa-window-restore"></i></div>
                <h3>No popup notices yet</h3>
                <p>Add an important notice, an offer or an admission date to greet visitors on the homepage.</p>
                <a href="{{ route('admin.popup-notices.create') }}" class="btn btn-primary"><i class="fas fa-plus"></i> New popup notice</a>
            </div>
        @else
            <div class="cms-table-wrap">
                <table class="cms-table">
                    <thead><tr><th style="width:84px">Picture</th><th>Name</th><th>Shown to</th><th>Per day</th><th>Dates</th><th>Status</th><th class="text-right"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                    @foreach($popups as $p)
                        @php([$tone, $label] = \App\Support\PopupNotice::state($p))
                        <tr>
                            <td>
                                @if($p->image)
                                    <a href="{{ route('admin.popup-notices.edit', $p->id) }}"><img src="{{ \App\Support\PopupNotice::imageUrl($p) }}" alt="" style="width:64px;height:64px;object-fit:cover;border-radius:8px;border:1px solid var(--cms-border)"></a>
                                @else
                                    <span class="muted" style="display:grid;place-items:center;width:64px;height:64px;border-radius:8px;border:1px dashed var(--cms-border)"><i class="fas fa-image"></i></span>
                                @endif
                            </td>
                            <td style="max-width:360px">
                                <a href="{{ route('admin.popup-notices.edit', $p->id) }}" class="strong">{{ $p->title }}</a>
                                @if($current && $current->id === $p->id)<span class="cms-badge cms-badge-live ml-1">Showing now</span>@endif
                                @if(!$p->image)
                                    <div class="text-danger small">No picture: this popup is not shown. Edit it and add one.</div>
                                @elseif($p->button_link)
                                    <div class="muted text-truncate small">Opens {{ $p->button_link }}</div>
                                @endif
                            </td>
                            <td>{{ ['all' => 'Everyone', 'guest' => 'Logged out', 'student' => 'Logged in'][$p->audience] ?? 'Everyone' }}</td>
                            <td class="text-nowrap">{{ $p->times_per_day }} {{ str_plural('time', $p->times_per_day) }}</td>
                            <td class="text-nowrap muted">
                                {{ $p->starts_on ? \Carbon\Carbon::parse($p->starts_on)->format('j M Y') : 'Now' }} – {{ $p->ends_on ? \Carbon\Carbon::parse($p->ends_on)->format('j M Y') : 'no end' }}
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.popup-notices.toggle', $p->id) }}">
                                    @csrf
                                    <button type="submit" class="cms-switch {{ (int) $p->is_active ? 'on' : '' }}" aria-pressed="{{ (int) $p->is_active ? 'true' : 'false' }}"><i></i>{{ $label }}</button>
                                </form>
                            </td>
                            <td class="text-right text-nowrap">
                                <div class="cms-actions">
                                    <a href="{{ route('admin.popup-notices.edit', $p->id) }}" class="cms-icon-btn" title="Edit" aria-label="Edit {{ $p->title }}"><i class="fas fa-pen"></i></a>
                                    <form method="POST" action="{{ route('admin.popup-notices.destroy', $p->id) }}" data-confirm-title="Delete popup notice?" data-confirm="“{{ $p->title }}” will be deleted.">
                                        @csrf
                                        <button type="submit" class="cms-icon-btn danger" title="Delete" aria-label="Delete {{ $p->title }}"><i class="fas fa-trash-alt"></i></button>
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
@endsection
