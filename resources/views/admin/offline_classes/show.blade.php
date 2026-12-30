@extends('layouts.admin')
{{-- Who booked one offline class. Prints as an attendance sheet. --}}
@php($OC = \App\Support\OfflineClasses::class)
@section('content')
    @component('admin.components.page-header', ['title' => $OC::dateText($class) . ', ' . $OC::timeText($class),
        'sub' => ($class->course ?: 'Batch #' . $class->batch_id) . ($class->title ? ' · ' . $class->title : '') . ' · ' . $class->venue])
        <a href="{{ route('admin.offline-classes.index') }}" class="btn btn-secondary btn-sm d-print-none">All classes</a>
        <a href="{{ route('admin.offline-classes.edit', $class->id) }}" class="btn btn-secondary btn-sm d-print-none">Edit</a>
        <a href="{{ route('admin.offline-classes.create', ['copy' => $class->id]) }}" class="btn btn-secondary btn-sm d-print-none">Copy to a new date</a>
        <button type="button" class="btn btn-secondary btn-sm d-print-none" onclick="window.print()">Print list</button>
    @endcomponent

    @include('admin.inc.flash')

    <section class="ad-card">
        <div class="ad-card__body d-flex flex-wrap align-items-center justify-content-between" style="gap:12px">
            <div>
                <strong class="tabular" style="font-size:20px">{{ $taken }} / {{ $class->seats }}</strong> seats booked
                @if($taken >= $class->seats)
                    @include('admin.components.chip', ['tone' => 'danger', 'label' => 'Seat limit full · booking off'])
                @elseif((int) $class->is_open)
                    @include('admin.components.chip', ['tone' => 'success', 'label' => 'Open'])
                @else
                    @include('admin.components.chip', ['tone' => 'warning', 'label' => 'Closed'])
                @endif
                <div class="ad-cell-sub">{{ $class->address }}</div>
            </div>
            <div class="d-print-none d-flex" style="gap:8px">
                <form method="post" action="{{ route('admin.offline-classes.toggle', $class->id) }}">@csrf
                    <button class="btn btn-secondary btn-sm">{{ (int) $class->is_open ? 'Close booking' : 'Open booking' }}</button></form>
                @unless($taken)
                    <form method="post" action="{{ route('admin.offline-classes.destroy', $class->id) }}" data-confirm="Delete this class?" data-confirm-label="Delete">@csrf
                        <button class="btn btn-outline-danger btn-sm">Delete</button></form>
                @endunless
            </div>
        </div>
    </section>

    <nav class="ad-tabs mt-3 d-print-none" aria-label="Bookings">
        <a href="{{ route('admin.offline-classes.show', $class->id) }}" @if($show === 'booked') aria-current="page" @endif>Booked <span class="ad-tabs__n">{{ $taken }}</span></a>
        <a href="{{ route('admin.offline-classes.show', [$class->id, 'show' => 'cancelled']) }}" @if($show === 'cancelled') aria-current="page" @endif>Cancelled <span class="ad-tabs__n">{{ $cancelled }}</span></a>
    </nav>

    <section class="ad-card">
        @if($bookings->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-chair', 'title' => $show === 'booked' ? 'No bookings yet' : 'No cancelled bookings'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>#</th><th>Student</th><th>Mobile</th><th>{{ $show === 'booked' ? 'Booked' : 'Cancelled' }}</th><th class="d-print-none">SMS</th>
                        <th class="ad-col-actions d-print-none"><span class="sr-only">Actions</span></th><th class="d-none d-print-table-cell">Signature</th></tr></thead>
                    <tbody>
                    @foreach($bookings as $i => $b)
                        <tr>
                            <td class="tabular">{{ $i + 1 }}</td>
                            <td><a class="ad-cell-main" href="{{ route('admin.student', $b->student_id) }}">{{ $b->name ?: 'No name' }}</a>
                                <div class="ad-cell-sub tabular">ID {{ trim((string) $b->sid) !== '' ? $b->sid : sprintf('%06d', $b->student_id) }}</div></td>
                            <td class="tabular">{{ $b->mobile }}</td>
                            <td class="ad-nowrap">{{ \Carbon\Carbon::parse($show === 'booked' ? $b->created_at : $b->cancelled_at)->format('j M, g:i A') }}
                                @if($show === 'cancelled')<div class="ad-cell-sub">by {{ $b->cancelled_by === 'admin' ? 'admin' : 'the student' }}</div>@endif</td>
                            <td class="d-print-none">
                                @if($b->sms_status === 'sent')
                                    @include('admin.components.chip', ['tone' => 'success', 'label' => 'Sent'])
                                @elseif($b->sms_status === 'failed')
                                    <span title="{{ $b->sms_error }}">@include('admin.components.chip', ['tone' => 'danger', 'label' => 'Failed'])</span>
                                    <div class="ad-cell-sub">{{ \Illuminate\Support\Str::limit($b->sms_error, 50) }}</div>
                                @else
                                    <span class="ad-cell-sub">—</span>
                                @endif
                            </td>
                            <td class="ad-col-actions ad-nowrap d-print-none">
                                @if($show === 'booked')
                                    <a href="{{ \App\Support\OfflineClasses::passUrl($b) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Pass</a>
                                    <form method="post" action="{{ route('admin.offline-bookings.sms', $b->id) }}" class="d-inline">@csrf<button class="btn btn-secondary btn-sm">Send SMS again</button></form>
                                    <form method="post" action="{{ route('admin.offline-bookings.cancel', $b->id) }}" class="d-inline"
                                          data-confirm="Cancel {{ $b->name ?: 'this student' }}’s seat? The seat becomes free for others." data-confirm-label="Cancel seat">@csrf
                                        <button class="btn btn-outline-danger btn-sm">Cancel</button></form>
                                @endif
                            </td>
                            <td class="d-none d-print-table-cell" style="min-width:140px"></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
