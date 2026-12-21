@extends('layouts.admin')
{{-- Enrolment list. Filters live in the URL (see EnrolmentFilters); actions are POST via data-post. --}}
@php
    $status = isset($filters['status']) ? $filters['status'] : '';
    $now = now();
@endphp

@section('content')
    @component('admin.components.page-header', [
        'title' => 'Enrolments',
        'sub' => number_format($items->total()) . ' ' . str_plural('row', $items->total()) .
            (isset($filters['age']) ? ($filters['age'] === 'recent' ? ' · requested in the last 30 days' : ' · requested more than 30 days ago') : ''),
    ])
        <a href="{{ route('admin.confirmations', isset($filters['batch']) ? ['batch' => $filters['batch']] : []) }}" class="btn btn-secondary btn-sm"><i class="fas fa-sms" aria-hidden="true"></i> Confirmation SMS</a>
        @if($canManage)<a href="{{ route('batch_student.create') }}" class="btn btn-primary btn-sm">Enrol a student</a>@endif
    @endcomponent

    @include('admin.inc.flash')

    <nav class="ad-tabs" aria-label="Enrolment status">
        @foreach($tabs as $key => $tab)
            <a href="{{ $tab['url'] }}" @if($status === $key) aria-current="page" @endif>
                {{ $tab['label'] }} <span class="ad-tabs__n">{{ number_format($tab['count']) }}</span>
            </a>
        @endforeach
    </nav>

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/batch_student') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Student</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="ID, name, e-mail or mobile">
            </div>
            <div class="ad-filters__field">
                <label for="f-batch">Batch</label>
                <select id="f-batch" name="batch" class="form-control">
                    <option value="">All batches</option>
                    @foreach($batchData as $b)
                        <option value="{{ $b->id }}" @if(($filters['batch'] ?? null) == $b->id) selected @endif>{{ $b->plan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ad-filters__field">
                <label for="f-age">Requested</label>
                <select id="f-age" name="age" class="form-control">
                    <option value="">Any time</option>
                    <option value="recent" @if(($filters['age'] ?? '') === 'recent') selected @endif>Last 30 days</option>
                    <option value="older" @if(($filters['age'] ?? '') === 'older') selected @endif>More than 30 days ago</option>
                </select>
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if(isset($filters['q']) || isset($filters['batch']) || isset($filters['age']))
                    <a class="btn btn-secondary" href="{{ url('/admin/batch_student') }}?status={{ $status }}">Clear</a>
                @endif
            </div>
        </form>

        @if($items->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-user-check', 'title' => 'No enrolments match these filters'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Student</th>
                        <th>Batch</th>
                        <th>Requested</th>
                        <th>Subscription</th>
                        <th class="num">Paid ৳</th>
                        <th class="num">Due ৳</th>
                        <th>Reference</th>
                        <th>Status</th>
                        <th class="ad-col-actions"><span class="sr-only">Actions</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($items as $e)
                        @php
                            $due = (float) $e->payable - (float) $e->paid;
                            $end = $e->subscription_end ? \Carbon\Carbon::parse($e->subscription_end) : null;
                        @endphp
                        <tr>
                            <td>
                                @if($e->student)
                                    <a class="ad-cell-main" href="{{ url('/admin/student_info/' . $e->student->id) }}">{{ $e->student->name ?: 'No name' }}</a>
                                    <div class="ad-cell-sub tabular">#{{ $e->student->id }} · {{ $e->student->mobile }}</div>
                                @else
                                    <span class="ad-cell-sub">Student #{{ $e->student_id }} not found</span>
                                @endif
                            </td>
                            <td>{{ optional($e->course)->plan ?: '—' }}</td>
                            <td class="tabular ad-nowrap" title="{{ $e->created_at }}">{{ $e->created_at ? $e->created_at->format('j M Y') : '—' }}</td>
                            <td class="tabular">
                                @if(!$end)
                                    <span class="ad-zero">—</span>
                                @elseif($end->lte($now))
                                    <span class="ad-cell-sub" title="Ended {{ $end->format('j M Y') }}">Over · {{ $end->format('j M Y') }}</span>
                                @else
                                    {{ $end->format('j M Y') }}
                                    <div class="ad-cell-sub {{ $end->diffInDays($now) < 7 ? 'ad-warn-text' : '' }}">{{ $end->diffInDays($now) }} d left</div>
                                @endif
                            </td>
                            <td class="num">{{ number_format((float) $e->paid) }}</td>
                            <td class="num">@if($due > 0)@if($e->enroll_status == 1)<a class="ad-warn-text" href="{{ route('admin.dues.show', $e->id) }}" title="Settle this due">{{ number_format($due) }}</a>@else<span class="ad-warn-text">{{ number_format($due) }}</span>@endif @else<span class="ad-zero">0</span>@endif</td>
                            <td class="ad-cell-sub">{{ $e->reference ?: '—' }}</td>
                            <td>
                                @if($e->enroll_status == 0)
                                    @include('admin.components.chip', ['tone' => 'warning', 'label' => 'Pending'])
                                @elseif($e->enroll_status == 1)
                                    @include('admin.components.chip', ['tone' => 'success', 'label' => 'Approved'])
                                @else
                                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Rejected'])
                                @endif
                            </td>
                            <td class="ad-col-actions">
                                @if($canManage)<a href="{{ route('batch_student.edit', $e->id) }}" class="btn btn-secondary btn-sm">Edit</a>@endif
                                @if($e->enroll_status == 0)
                                    <a data-post data-confirm="Approve this enrolment? The student gets access to the batch." data-confirm-label="Approve"
                                       href="{{ route('batch_student_approve', $e->id) }}" class="btn btn-success btn-sm">Approve</a>
                                    <a data-post data-confirm="Reject this enrolment request?" data-confirm-label="Reject"
                                       href="{{ route('batch_student_reject', $e->id) }}" class="btn btn-secondary btn-sm">Reject</a>
                                @elseif($e->enroll_status == 1)
                                    @if($canManage && (!$end || $end->gt($now)))
                                        <a data-post data-confirm="Send the enrolment confirmation SMS to {{ optional($e->student)->name ?: 'this student' }} now?" data-confirm-label="Send"
                                           href="{{ route('admin.confirmations.one', $e->id) }}" class="btn btn-secondary btn-sm" title="Send the confirmation SMS">SMS</a>
                                    @endif
                                    <a data-post data-confirm="Deactivate this enrolment? The student loses access to the batch." data-confirm-label="Deactivate"
                                       href="{{ route('batch_student_deactivate', $e->id) }}" class="btn btn-secondary btn-sm">Deactivate</a>
                                @else
                                    <a data-post data-confirm="Activate this enrolment again?" data-confirm-label="Activate"
                                       href="{{ route('batch_student_activate', $e->id) }}" class="btn btn-secondary btn-sm">Activate</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($items->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($items->firstItem()) }}–{{ number_format($items->lastItem()) }} of {{ number_format($items->total()) }}</span>
                    {{ $items->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
