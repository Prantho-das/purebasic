@extends('layouts.admin')
{{-- Student list and top-bar search results (AdminController@studentsList / findStudent). --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => $q !== '' ? 'Students matching "' . $q . '"' : 'Students',
        'sub' => number_format($items->total()) . ' ' . str_plural('student', $items->total()) . ($withSubscription ? ' with an active subscription' : ''),
    ])
    @endcomponent

    @include('admin.inc.flash')

    <nav class="ad-tabs" aria-label="Student status">
        @foreach($tabs as $key => $tab)
            <a href="{{ $tab['url'] }}" @if($status === $key) aria-current="page" @endif>
                {{ $tab['label'] }} <span class="ad-tabs__n">{{ number_format($tab['count']) }}</span>
            </a>
        @endforeach
    </nav>

    <div class="ad-card">
        <form class="ad-filters" method="get" action="{{ url('/admin/student_info') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="f-q">Student</label>
                <input id="f-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="ID, name, e-mail or mobile">
            </div>
            <div class="ad-filters__field">
                <label for="f-with">Subscription</label>
                <select id="f-with" name="with" class="form-control">
                    <option value="">Any</option>
                    <option value="subscription" @if($withSubscription) selected @endif>Active subscription</option>
                </select>
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Apply</button>
                @if($q !== '' || $withSubscription)
                    <a class="btn btn-secondary" href="{{ url('/admin/student_info') }}?status={{ $status }}">Clear</a>
                @endif
            </div>
        </form>

        @if($items->isEmpty())
            @include('admin.components.empty-state', [
                'icon' => 'fa-search',
                'title' => $q !== '' ? 'No students match "' . $q . '"' : 'No students here',
                'text' => $q !== '' ? 'Try a student ID, at least 4 digits of the mobile number, or part of the name.' : null,
            ])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Student</th>
                        <th>Mobile</th>
                        <th>Country</th>
                        <th class="num" title="Approved enrolments with an end date in the future">Active subscriptions</th>
                        <th title="The list is sorted by this">Last change</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($items as $s)
                        <tr>
                            <td>
                                <div class="ad-person">
                                    <img class="ad-avatar" alt="" loading="lazy"
                                         src="{{ $s->photo ? asset('uploads/user/' . $s->photo) : asset('assets/images/placeholder.svg') }}">
                                    <div>
                                        <a class="ad-cell-main" href="{{ url('/admin/student_info/' . $s->id) }}">{{ $s->name ?: 'No name' }}</a>
                                        <div class="ad-cell-sub">#{{ $s->id }} · {{ $s->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="tabular ad-nowrap">{{ $s->mobile ?: '—' }}</td>
                            <td>{{ $s->country ?: '—' }}</td>
                            <td class="num">@if($s->active_subscriptions){{ $s->active_subscriptions }}@else<span class="ad-zero">0</span>@endif</td>
                            <td class="tabular ad-nowrap">{{ $s->updated_at ? $s->updated_at->format('j M Y') : '—' }}</td>
                            <td>
                                @if((string) $s->status === '0')
                                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Archived'])
                                @else
                                    @include('admin.components.chip', ['tone' => 'success', 'label' => 'Active'])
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
