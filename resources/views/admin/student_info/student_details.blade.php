@extends('layouts.admin')
{{-- One student at a glance. Read-only: every action opens the screen that already does it.
     "View as student" links open the older pages that render what the student sees. --}}
@php
    $displayName = $s->name ?: 'Student #' . $s->id;
    $taka = function ($v) { return '৳' . number_format((float) $v); };
    $fmt = function ($v) { return $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); };
    // Zero dates ("0000-00-00") exist in old rows: treat anything before 2000 as unknown.
    $day = function ($v) { return $v && strpos((string) $v, '0000') !== 0 && ($d = \Carbon\Carbon::parse($v)) && $d->year >= 2000 ? $d->format('j M Y') : null; };
    $states = [
        'active' => ['success', 'Active'], 'expiring' => ['warning', 'Ends soon'], 'expired' => ['neutral', 'Expired'],
        'pending' => ['warning', 'Pending'], 'rejected' => ['neutral', 'Rejected'],
    ];
    $archived = (string) $s->status === '0';
    $details = array_filter([
        'Mobile' => $s->mobile, 'WhatsApp' => $s->whatsapp_number, 'E-mail' => $s->email, 'BMDC' => $s->BMDC,
        'Medical college' => $s->medical, 'Session' => $s->sessionn, 'Level' => $s->levell, 'Position' => $s->position,
        'Qualification' => $s->qualification, 'Gender' => $s->gender ? ucfirst($s->gender) : null, 'Date of birth' => $s->birth,
        'Country' => $s->country, 'Address' => $s->address,
    ], function ($v) { return $v !== null && trim((string) $v) !== ''; });
@endphp
@section('content')
    @include('admin.inc.flash')

    <header class="ad-profile">
        <img class="ad-profile__photo" alt="" src="{{ $s->photo ? asset('uploads/user/' . $s->photo) : asset('assets/images/placeholder.svg') }}">
        <div class="ad-profile__main">
            <h1 class="ad-page-header__title">{{ $displayName }}</h1>
            <p class="ad-page-header__sub tabular">
                #{{ $s->id }}@if($s->student_id) · {{ $s->student_id }}@endif
                @if($s->mobile) · <a href="tel:{{ $s->mobile }}">{{ $s->mobile }}</a>@endif
                @if($day($s->created_at)) · joined {{ $day($s->created_at) }}@endif
            </p>
            <div class="ad-profile__chips">
                @if($archived)
                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Archived'])
                @elseif($activeCount)
                    @include('admin.components.chip', ['tone' => 'success', 'label' => $activeCount . ' active ' . str_plural('subscription', $activeCount)])
                @else
                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'No active subscription'])
                @endif
                @if($pendingCount)
                    <a href="{{ url('/admin/batch_student') . '?status=pending&q=' . $s->id }}">@include('admin.components.chip', ['tone' => 'warning', 'label' => $pendingCount . ' pending ' . str_plural('request', $pendingCount)])</a>
                @endif
                @include('admin.components.chip', ['tone' => 'neutral', 'label' => $s->otp_required ? 'Login code on' : 'Login code off'])
            </div>
        </div>
        <div class="ad-page-header__actions">
            <a href="{{ url('/admin/updateProfile/user/' . $s->id) }}" class="btn btn-secondary btn-sm">Edit profile</a>
            <div class="dropdown d-inline-block">
                <button type="button" class="btn btn-secondary btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">More</button>
                <div class="dropdown-menu dropdown-menu-right">
                    <h6 class="dropdown-header">View as the student sees it</h6>
                    <a class="dropdown-item" href="{{ url('/admin/profile/user/' . $s->id) }}">Profile</a>
                    <a class="dropdown-item" href="{{ url('/admin/payment/user/' . $s->id) }}">Payment history</a>
                    <a class="dropdown-item" href="{{ url('/admin/lecture/user/' . $s->id) }}">Lectures</a>
                    <a class="dropdown-item" href="{{ url('/admin/live_class/user/' . $s->id) }}">Live classes</a>
                    <a class="dropdown-item" href="{{ url('/admin/discussion/user/' . $s->id) }}">Discussion</a>
                    <a class="dropdown-item" href="{{ url('/admin/exam/user/' . $s->id) }}">Model tests</a>
                    <a class="dropdown-item" href="{{ url('/admin/modeltest/user/' . $s->id) }}">Model test history</a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" data-post
                       data-confirm="{{ $s->otp_required ? 'Turn off the login code (OTP) for this student? They will sign in with their password only.' : 'Turn on the login code (OTP) for this student?' }}"
                       data-confirm-label="{{ $s->otp_required ? 'Turn off' : 'Turn on' }}"
                       href="{{ url('/admin/' . ($s->otp_required ? 'disable' : 'enable') . '/otpRequired/' . $s->id) }}">{{ $s->otp_required ? 'Turn off login code' : 'Turn on login code' }}</a>
                </div>
            </div>
        </div>
    </header>

    <div class="ad-kpis">
        @include('admin.components.kpi', ['label' => 'Enrolments', 'value' => number_format($enrolments->count()),
            'base' => $activeCount . ' active · ' . $pendingCount . ' pending', 'icon' => 'fa-user-check'])
        @include('admin.components.kpi', ['label' => 'Paid', 'value' => $taka($money['paid']), 'base' => 'of ' . $taka($money['payable']) . ' payable', 'icon' => 'fa-receipt', 'tone' => 'money'])
        @include('admin.components.kpi', ['label' => 'Due', 'value' => $taka($money['due']), 'base' => $money['due'] > 0 ? 'on approved enrolments' : 'nothing owed',
            'icon' => 'fa-hand-holding-usd', 'tone' => $money['due'] > 0 ? 'warn' : null, 'href' => $money['due'] > 0 ? url('/admin/dues') . '?q=' . $s->id : null])
        @include('admin.components.kpi', ['label' => 'Exams taken', 'value' => number_format($examStats->n),
            'base' => number_format($examStats->exams) . ' different ' . str_plural('exam', $examStats->exams), 'icon' => 'fa-clipboard-check',
            'href' => $examStats->n ? url('/admin/student/result') . '?q=' . $s->id : null])
    </div>

    <div class="ad-grid-main">
        <div>
            <section class="ad-card" aria-labelledby="enr-title">
                <div class="ad-card__head"><h2 class="ad-card__title" id="enr-title">Enrolments</h2></div>
                @if($enrolments->isEmpty())
                    @include('admin.components.empty-state', ['icon' => 'fa-user-check', 'title' => 'Not enrolled in any batch'])
                @else
                    <div class="ad-table-wrap">
                        <table class="ad-table">
                            <thead>
                            <tr>
                                <th style="min-width: 200px">Batch</th>
                                <th>Status</th>
                                <th>Subscription</th>
                                <th class="num">Paid ৳</th>
                                <th class="num">Due ৳</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($enrolments as $e)
                                <tr>
                                    <td>
                                        <span class="ad-cell-main">{{ $e->plan ?: 'Batch #' . $e->batch_id }}</span>
                                        <div class="ad-cell-sub tabular">Requested {{ $day($e->created_at) ?: '—' }}</div>
                                    </td>
                                    <td>@include('admin.components.chip', ['tone' => $states[$e->state][0], 'label' => $states[$e->state][1]])</td>
                                    <td class="tabular ad-nowrap">
                                        @php($from = $day($e->subscription_start))
                                        @php($to = $day($e->subscription_end))
                                        @if($from && $to){{ $from }} – {{ $to }}@elseif($to)until {{ $to }}@else<span class="ad-zero">—</span>@endif
                                    </td>
                                    <td class="num">{{ number_format((float) $e->paid) }}<div class="ad-cell-sub">of {{ number_format((float) $e->payable) }}</div></td>
                                    <td class="num">
                                        @if($e->due > 0 && (int) $e->enroll_status === 1)
                                            <a class="ad-warn-text" href="{{ route('admin.dues.show', $e->id) }}" title="Settle this due">{{ number_format($e->due) }}</a>
                                        @elseif($e->due > 0)
                                            <span class="ad-cell-sub" title="Not owed until the request is approved">{{ number_format($e->due) }}</span>
                                        @else
                                            <span class="ad-zero">0</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="ad-card" aria-labelledby="res-title">
                <div class="ad-card__head">
                    <h2 class="ad-card__title" id="res-title">Recent exam results</h2>
                    @if($examStats->n > $results->count())<a href="{{ url('/admin/student/result') . '?q=' . $s->id }}" class="ad-card__link">All {{ number_format($examStats->n) }}</a>@endif
                </div>
                @if($results->isEmpty())
                    @include('admin.components.empty-state', ['icon' => 'fa-poll', 'title' => 'No exams taken yet'])
                @else
                    <div class="ad-table-wrap">
                        <table class="ad-table">
                            <thead><tr><th>Exam</th><th>Taken</th><th class="num">Score</th></tr></thead>
                            <tbody>
                            @foreach($results as $r)
                                <tr>
                                    <td><a href="{{ route('admin.point_lint', $r->modeltest_id) }}">{{ $r->exam_name }}</a></td>
                                    <td class="tabular ad-nowrap">{{ \Carbon\Carbon::parse($r->created_at)->format('j M Y, H:i') }}</td>
                                    <td class="num">@include('admin.result._score', ['r' => $r, 'marks' => $r->marks])</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <section class="ad-card" aria-labelledby="pay-title">
                <div class="ad-card__head"><h2 class="ad-card__title" id="pay-title">Money received</h2></div>
                @if($renewals->isEmpty() && $payments->isEmpty())
                    @include('admin.components.empty-state', ['icon' => 'fa-receipt', 'title' => 'No payments recorded'])
                @else
                    <div class="ad-table-wrap">
                        <table class="ad-table">
                            <thead><tr><th>Date</th><th>Batch</th><th>How</th><th class="num">Amount ৳</th></tr></thead>
                            <tbody>
                            @foreach($renewals as $h)
                                <tr>
                                    <td class="tabular ad-nowrap">{{ $day($h->created_at) ?: '—' }}</td>
                                    <td>{{ $h->plan ?: '—' }}</td>
                                    <td>Renewal / enrolment<div class="ad-cell-sub tabular">{{ $day($h->subscription_end) ? 'until ' . $day($h->subscription_end) : '' }}</div></td>
                                    <td class="num">{{ number_format((float) $h->paid) }}</td>
                                </tr>
                            @endforeach
                            @foreach($payments as $p)
                                <tr>
                                    <td class="tabular ad-nowrap">{{ $day($p->created_at) ?: '—' }}</td>
                                    <td>{{ $p->plan ?: '—' }}</td>
                                    <td>
                                        Payment submission{{ $p->mar ? ' · ' . $p->mar : '' }}
                                        <div class="ad-cell-sub">
                                            @if((int) $p->status === 2)Removed
                                            @elseif((int) $p->is_approve === 1)Approved
                                            @elseif((int) $p->is_approve === 2)Rejected
                                            @else<span class="ad-warn-text">Waiting for approval</span>@endif
                                            @if($p->transaction) · {{ $p->transaction }}@endif
                                        </div>
                                    </td>
                                    <td class="num">{{ number_format((float) $p->amount) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @if($settlements)
                    <p class="ad-cell-sub px-3 pb-3 mb-0">Plus {{ $settlements }} manual {{ str_plural('settlement', $settlements) }} of old dues
                        (<a href="{{ url('/admin/dues') . '?tab=settled&q=' . $s->id }}">see settlements</a>).</p>
                @endif
            </section>
        </div>

        <section class="ad-card" aria-labelledby="det-title">
            <div class="ad-card__head"><h2 class="ad-card__title" id="det-title">Details</h2>
                <a href="{{ url('/admin/updateProfile/user/' . $s->id) }}" class="ad-card__link">Edit</a></div>
            @if($details)
                <dl class="ad-dl">
                    @foreach($details as $label => $value)
                        <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                    @endforeach
                </dl>
            @else
                @include('admin.components.empty-state', ['icon' => 'fa-id-card', 'title' => 'No details filled in'])
            @endif
        </section>
    </div>
@endsection
