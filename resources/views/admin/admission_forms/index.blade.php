@extends('layouts.admin')
{{-- Read-only: what students filled in on the website's admission form. --}}
@php $filtered = $q !== '' || $batch; @endphp
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Admission forms',
        'sub' => number_format($forms->total()) . ($filtered ? ' of ' . number_format($total) : '') . ' ' . str_plural('form', $forms->total()) . ' sent from the website',
    ])
    @endcomponent

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/admission-forms') }}">
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Search</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="Name, phone, e-mail, BMDC, college, transaction or student ID">
            </div>
            <div class="ad-filters__field">
                <label for="f-batch">Batch</label>
                <select id="f-batch" name="batch" class="form-control">
                    <option value="">All batches</option>
                    @foreach($batches as $b)
                        <option value="{{ $b->id }}" @if($batch === (int) $b->id) selected @endif>{{ $b->plan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if($filtered)<a href="{{ url('/admin/admission-forms') }}" class="btn btn-secondary">Clear</a>@endif
            </div>
        </form>

        @if($forms->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-file-signature', 'title' => $filtered ? 'Nothing matches' : 'No admission forms yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th class="num">#</th>
                        <th>Student</th>
                        <th>Contact</th>
                        <th>BMDC · session · college</th>
                        <th>Batch</th>
                        <th>Payment</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($forms as $a)
                        <tr>
                            <td class="num tabular ad-cell-sub">{{ $a->id }}</td>
                            <td>
                                @if($a->student_name !== null)
                                    <a href="{{ route('admin.student', $a->pb_id) }}" class="ad-cell-main">{{ $a->name ?: $a->student_name }}</a>
                                    @if($a->student_code)<div class="ad-cell-sub tabular">{{ $a->student_code }}</div>@endif
                                @else
                                    <span class="ad-cell-main">{{ $a->name ?: '—' }}</span>
                                    <div class="ad-cell-sub">Account #{{ $a->pb_id }} no longer exists</div>
                                @endif
                            </td>
                            <td>
                                <div class="tabular">{{ $a->phone_number ?: '—' }}</div>
                                @if($a->email)<div class="ad-cell-sub">{{ $a->email }}</div>@endif
                            </td>
                            <td>
                                <div>{{ $a->bmdc ?: '—' }}@if($a->session) · {{ $a->session }}@endif</div>
                                @if($a->college)<div class="ad-cell-sub">{{ $a->college }}</div>@endif
                                @if($a->address)<div class="ad-cell-sub">{{ $a->address }}</div>@endif
                            </td>
                            <td>{{ $a->plan ?: ($a->batch_id ? 'Batch #' . $a->batch_id : '—') }}</td>
                            <td>
                                <div>{{ $a->payment_method ?: '—' }}</div>
                                @if($a->transaction_id)<div class="ad-cell-sub tabular">{{ $a->transaction_id }}</div>@endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($forms->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($forms->firstItem()) }}–{{ number_format($forms->lastItem()) }} of {{ number_format($forms->total()) }}</span>
                    {{ $forms->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
