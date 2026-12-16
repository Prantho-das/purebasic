@extends('layouts.admin')
{{--
    Dashboard: "Does anything need an admin's action today, and is enrolment healthy?"
    Numbers come from App\Services\Admin\DashboardStats, live on every load. Each tile opens the
    enrolment list with the same filter, so the list shows exactly the rows counted.
    Deviation from ADMIN-DASHBOARD-DESIGN.md: the two money tiles are left out until the owner
    confirms which column is money received (never show a guessed total).
--}}
@php
    $enrol = function (array $q) { return url('/admin/batch_student') . '?' . http_build_query($q); };
    $n = function ($v) { return number_format($v); };
    $overdue = $summary['pending'] > 0 && $summary['pending_oldest_days'] > \App\Services\Admin\DashboardStats::OVERDUE_DAYS;

    $prev = $summary['new_previous'];
    if ($prev < 5) {
        $newBase = 'was ' . $prev;
        $newDrop = false;
    } else {
        $pct = round(($summary['new'] - $prev) / $prev * 100);
        $newBase = ($pct > 0 ? '+' : ($pct < 0 ? '−' : '±')) . abs($pct) . '% vs ' . $n($prev);
        $newDrop = $pct <= -30 && $prev >= 20;
    }
    $maxWeek = max(1, max(array_column($weeks, 'count')));
@endphp

@section('content')
    @component('admin.components.page-header', ['title' => 'Dashboard', 'sub' => now()->format('l, j F Y')])
        <a href="{{ url('/admin/batch_student') }}" class="btn btn-secondary btn-sm">All enrolments</a>
    @endcomponent

    @include('admin.inc.flash')

    <div class="ad-kpis">
        @include('admin.components.kpi', [
            'label' => 'Waiting for approval', 'icon' => 'fa-user-clock', 'tone' => $summary['pending'] ? 'warn' : null,
            'value' => $n($summary['pending']), 'alert' => $overdue,
            'base' => $summary['pending'] ? 'last 30 days · oldest ' . $summary['pending_oldest_days'] . ' d' : 'last 30 days',
            'href' => $enrol(['status' => 'pending', 'age' => 'recent']),
        ])
        @include('admin.components.kpi', [
            'label' => 'Active subscriptions', 'icon' => 'fa-user-check',
            'value' => $n($summary['active']),
            'base' => $n($summary['active_students']) . ' ' . str_plural('student', $summary['active_students']),
            'href' => $enrol(['status' => 'active']),
        ])
        @include('admin.components.kpi', [
            'label' => 'New requests, 30 days', 'icon' => 'fa-user-plus',
            'value' => $n($summary['new']), 'base' => $newBase, 'alert' => $newDrop,
            'title' => 'Requests in the last 30 days, compared with the 30 days before',
            'href' => $enrol(['age' => 'recent']),
        ])
        @include('admin.components.kpi', [
            'label' => 'Ending in 7 days', 'icon' => 'fa-hourglass-half', 'tone' => $summary['expiring'] ? 'warn' : null,
            'value' => $n($summary['expiring']), 'base' => 'renewal follow-up',
            'href' => $enrol(['status' => 'expiring']),
        ])
    </div>

    <div class="ad-grid-main">
        <section class="ad-card" aria-labelledby="ad-weekly-title">
            <div class="ad-card__head">
                <h2 class="ad-card__title" id="ad-weekly-title">New enrolment requests per week</h2>
                <span class="ad-card__meta">{{ count($weeks) }} weeks</span>
            </div>
            <div class="ad-card__body">
                <ol class="ad-bars" aria-label="Requests per week">
                    @foreach($weeks as $w)
                        <li class="ad-bars__col{{ $w['current'] ? ' is-current' : '' }}{{ $w['count'] ? '' : ' is-zero' }}"
                            title="Week of {{ $w['from']->format('j M') }}{{ $w['current'] ? ' (so far)' : '' }}: {{ $w['count'] }}">
                            <span class="ad-bars__val">{{ $w['count'] ?: '' }}</span>
                            <span class="ad-bars__bar" style="height: {{ $w['count'] ? max(2, round($w['count'] / $maxWeek * 100)) : 0 }}%"></span>
                            <span class="ad-bars__label">{{ $w['from']->format('j M') }}</span>
                        </li>
                    @endforeach
                </ol>
                @if(array_sum(array_column($weeks, 'count')) === 0)
                    <p class="ad-bars-empty">No requests in these {{ count($weeks) }} weeks</p>
                @endif
            </div>
        </section>

        <section class="ad-card" aria-labelledby="ad-actions-title">
            <div class="ad-card__head">
                <h2 class="ad-card__title" id="ad-actions-title">Needs action</h2>
            </div>
            <ul class="ad-actions">
                @if($summary['pending'])
                    <li class="{{ $overdue ? 'is-warn' : '' }}">
                        <span class="ad-actions__n">{{ $n($summary['pending']) }}</span>
                        <span class="ad-actions__what">{{ str_plural('request', $summary['pending']) }} to approve</span>
                        <a class="btn btn-primary btn-sm" href="{{ $enrol(['status' => 'pending', 'age' => 'recent']) }}">Review</a>
                    </li>
                @endif
                @if($summary['expiring'])
                    <li class="is-warn">
                        <span class="ad-actions__n">{{ $n($summary['expiring']) }}</span>
                        <span class="ad-actions__what">{{ str_plural('subscription', $summary['expiring']) }} ending this week</span>
                        <a class="btn btn-secondary btn-sm" href="{{ $enrol(['status' => 'expiring']) }}">View</a>
                    </li>
                @endif
                @if(!$summary['pending'] && !$summary['expiring'])
                    <li class="is-ok"><i class="fas fa-check-circle" aria-hidden="true"></i><span class="ad-actions__what">Nothing waiting</span></li>
                @endif
                @if($summary['pending_older'])
                    <li class="is-muted">
                        <span class="ad-actions__n">{{ $n($summary['pending_older']) }}</span>
                        <span class="ad-actions__what" title="Pending requests made more than 30 days ago; most are abandoned sign-ups">older pending requests</span>
                        <a class="btn btn-secondary btn-sm" href="{{ $enrol(['status' => 'pending', 'age' => 'older']) }}">View</a>
                    </li>
                @endif
            </ul>
            @if($otp)
                <div class="ad-card__foot" title="Login code of the office's test student account">
                    <span>Test student login code</span>
                    <code class="tabular">{{ $otp }}</code>
                </div>
            @endif
        </section>
    </div>

    @php
        $cards = function (array $q) { return url('/admin/batchPackage') . '?' . http_build_query($q); };
        $catTotal = array_sum(array_column($categories, 'total'));
        $catShown = array_sum(array_column($categories, 'shown'));
    @endphp
    <section class="ad-card" aria-labelledby="ad-categories-title">
        <div class="ad-card__head">
            <h2 class="ad-card__title" id="ad-categories-title">Courses per category</h2>
            <a class="ad-card__link" href="{{ route('admin.batch-categories.index') }}">Manage categories</a>
        </div>
        @if(empty($categories))
            @include('admin.components.empty-state', ['icon' => 'fa-th-large', 'title' => 'No course categories yet'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Category</th>
                        <th class="num">Courses</th>
                        <th class="num" title="Course cards shown on the website">On website</th>
                        <th class="num">Hidden</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($categories as $c)
                        <tr>
                            <td class="ad-cell-main">
                                {{ $c['name'] }}
                                @if($c['missing'])
                                    <span class="ad-chip ad-chip--warning" title="These cards point to a category that does not exist. Edit the cards to pick one.">Category missing</span>
                                @elseif(!$c['active'])
                                    <span class="ad-chip ad-chip--neutral" title="Switched off: the category has no page on the website">Off</span>
                                @endif
                            </td>
                            <td class="num">@if($c['total'])<a href="{{ $cards(['category' => $c['id']]) }}"><strong>{{ $n($c['total']) }}</strong></a>@else<span class="ad-zero">0</span>@endif</td>
                            <td class="num">@if($c['shown'])<a href="{{ $cards(['category' => $c['id'], 'shown' => 1]) }}">{{ $n($c['shown']) }}</a>@else<span class="ad-zero">0</span>@endif</td>
                            <td class="num">@if($c['hidden'])<a href="{{ $cards(['category' => $c['id'], 'shown' => 0]) }}">{{ $n($c['hidden']) }}</a>@else<span class="ad-zero">0</span>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td class="ad-cell-main"><strong>All categories</strong></td>
                        <td class="num"><a href="{{ url('/admin/batchPackage') }}"><strong>{{ $n($catTotal) }}</strong></a></td>
                        <td class="num"><strong>{{ $n($catShown) }}</strong></td>
                        <td class="num"><strong>{{ $n($catTotal - $catShown) }}</strong></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>

    <section class="ad-card" aria-labelledby="ad-batches-title">
        <div class="ad-card__head">
            <h2 class="ad-card__title" id="ad-batches-title">Batches</h2>
            <div class="ad-seg" role="group" aria-label="Which batches">
                <a href="{{ url('/admin') }}" @if(!$showAll) aria-current="true" @endif>Current</a>
                <a href="{{ url('/admin') }}?batches=all" @if($showAll) aria-current="true" @endif>All</a>
            </div>
        </div>
        @if(empty($batches))
            @include('admin.components.empty-state', ['icon' => 'fa-layer-group', 'title' => 'No batch has active, pending or new enrolments'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead>
                    <tr>
                        <th>Batch</th>
                        <th class="num">Active</th>
                        <th class="num">Ending 7 d</th>
                        <th class="num">Pending 30 d</th>
                        <th class="num">New 30 d</th>
                        <th class="num">Approved, all time</th>
                        <th><span class="sr-only">Lists</span></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($batches as $b)
                        <tr>
                            <td class="ad-cell-main">{{ $b['name'] }}</td>
                            <td class="num">@if($b['active'])<a href="{{ $enrol(['status' => 'active', 'batch' => $b['id']]) }}">{{ $n($b['active']) }}</a>@else<span class="ad-zero">0</span>@endif</td>
                            <td class="num">@if($b['expiring'])<a class="ad-warn-text" href="{{ $enrol(['status' => 'expiring', 'batch' => $b['id']]) }}">{{ $n($b['expiring']) }}</a>@else<span class="ad-zero">0</span>@endif</td>
                            <td class="num">@if($b['pending'])<a class="ad-warn-text" href="{{ $enrol(['status' => 'pending', 'age' => 'recent', 'batch' => $b['id']]) }}">{{ $n($b['pending']) }}</a>@else<span class="ad-zero">0</span>@endif</td>
                            <td class="num">@if($b['new'])<a href="{{ $enrol(['age' => 'recent', 'batch' => $b['id']]) }}">{{ $n($b['new']) }}</a>@else<span class="ad-zero">0</span>@endif</td>
                            <td class="num">@if($b['approved'])<a href="{{ $enrol(['status' => 'approved', 'batch' => $b['id']]) }}">{{ $n($b['approved']) }}</a>@else<span class="ad-zero">0</span>@endif</td>
                            <td class="ad-row-links">
                                <a href="{{ url('/admin/batch_student/' . $b['id'] . '/mobile') }}" title="Phone list (approved)"><i class="fas fa-phone" aria-hidden="true"></i><span class="sr-only">Phone list for {{ $b['name'] }}</span></a>
                                <a href="{{ url('/admin/batch_student/' . $b['id'] . '/whatsapp') }}" title="WhatsApp list (approved)"><i class="fab fa-whatsapp" aria-hidden="true"></i><span class="sr-only">WhatsApp list for {{ $b['name'] }}</span></a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
