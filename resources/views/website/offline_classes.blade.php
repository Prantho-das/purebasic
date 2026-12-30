@extends('layouts.register')
@section('title', 'Offline classes - Pure Basic')
@section('content')
{{-- Offline classes: the student books a seat (OfflineBookingController, App\Support\OfflineClasses). --}}
<link rel="stylesheet" href="{{ asset('assets/css/site-pages.css') }}?v=6">
@php($OC = \App\Support\OfflineClasses::class)

@include('website.partials.page_banner', ['title' => 'Offline classes'])

<section class="sp-section sp-soft">
    <div class="container ed-container-expand ob-wrap">
        @if (session('success'))<div class="ob-alert ob-alert--ok" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="ob-alert ob-alert--error" role="alert">{{ session('error') }}</div>@endif

        @if ($mine->count())
            <h2 class="ob-h">Your bookings</h2>
            <div class="ob-list">
                @foreach ($mine as $b)
                    <article class="ob-card ob-card--mine">
                        <div class="ob-date"><strong>{{ \Carbon\Carbon::parse($b->class_date)->format('d') }}</strong><span>{{ \Carbon\Carbon::parse($b->class_date)->format('M') }}</span></div>
                        <div class="ob-body">
                            <span class="ob-course">{{ $b->course }}</span>
                            <h3>{{ $b->title ?: 'Offline class' }}</h3>
                            <p class="ob-meta">{{ $OC::dateText($b) }} · {{ $OC::timeText($b) }}<br>{{ $b->venue }}</p>
                        </div>
                        <div class="ob-actions">
                            <a class="common-btn-design sp-btn ob-btn" href="{{ route('offline.pass', $b->token) }}">Booking pass</a>
                            @if ($OC::studentCanCancel($b))
                                <form method="post" action="{{ route('offline.cancel', $b->id) }}" onsubmit="return confirm('Cancel this booking? Your seat goes to someone else.')">
                                    @csrf<button type="submit" class="ob-link">Cancel booking</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <h2 class="ob-h">{{ $mine->count() ? 'More classes' : 'Book a seat' }}</h2>
        @if (!$eligible)
            <div class="sp-panel">
                <h2>No offline classes for your courses</h2>
                <p>Offline classes are open to students whose enrolment in the selected courses is approved and running.</p>
                <div class="sp-panel__actions"><a href="{{ url('/student/profile/' . $student->id) }}#courses" class="sp-btn-ghost">My courses</a></div>
            </div>
        @elseif ($classes->isEmpty())
            <div class="sp-panel">
                <h2>No classes to book right now</h2>
                <p>New dates are added here. Check again soon.</p>
            </div>
        @else
            @php($full = $classes->filter(function ($c) use ($taken) { return $c->seats - ($taken[$c->id] ?? 0) <= 0; }))
            @if ($full->count())
                <div class="ob-alert ob-alert--full" role="status">
                    <strong>{{ $OC::FULL_TEXT }}</strong>
                    @if ($full->count() === $classes->count())
                        All seats of {{ $classes->count() === 1 ? 'this class' : 'these classes' }} are booked, so booking is closed. If someone cancels, the seat opens again here.
                    @else
                        {{ $full->map(function ($c) use ($OC) { return $OC::dateText($c); })->implode(', ') }}: all seats are booked, so booking is closed for {{ $full->count() === 1 ? 'that class' : 'those classes' }}.
                    @endif
                </div>
            @endif
            <p class="ob-rule">Seats are limited. Book early: when all seats are taken, booking closes.</p>
            <div class="ob-list">
                @foreach ($classes as $c)
                    @php($left = max(0, $c->seats - ($taken[$c->id] ?? 0)))
                    @php($why = $reasons[$c->id])
                    <article class="ob-card {{ $left === 0 ? 'is-full' : '' }}">
                        <div class="ob-date"><strong>{{ \Carbon\Carbon::parse($c->class_date)->format('d') }}</strong><span>{{ \Carbon\Carbon::parse($c->class_date)->format('M') }}</span></div>
                        <div class="ob-body">
                            <span class="ob-course">{{ $c->course }}</span>
                            <h3>{{ $c->title ?: 'Offline class' }}</h3>
                            <p class="ob-meta">{{ $OC::dateText($c) }} · {{ $OC::timeText($c) }}<br>{{ $c->venue }}, {{ $c->address }}</p>
                            @if ($c->note)<p class="ob-note">{{ $c->note }}</p>@endif
                        </div>
                        <div class="ob-actions">
                            @if ($left === 0)
                                <span class="ob-full-badge">{{ $OC::FULL_TEXT }}</span>
                                <span class="ob-why">{{ $c->seats == 1 ? 'The seat is' : 'All ' . $c->seats . ' seats are' }} booked. Booking is closed.</span>
                            @else
                                <span class="ob-seats {{ $left <= 5 ? 'is-low' : '' }}">{{ $left }} of {{ $c->seats }} seats left</span>
                            @endif
                            @if ($left === 0)
                            @elseif ($why === null)
                                <form method="post" action="{{ route('offline.book', $c->id) }}" onsubmit="this.querySelector('button').disabled = true">
                                    @csrf<button type="submit" class="common-btn-design sp-btn ob-btn">Book my seat</button>
                                </form>
                            @else
                                <span class="ob-why">{{ $why }}</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

<style>
    .ob-wrap { max-width: 920px; }
    .ob-h { font-size: 22px; font-weight: 700; margin: 8px 0 14px; color: #0f172a; }
    .ob-rule { color: #475467; margin: -6px 0 14px; }
    .ob-list { display: grid; gap: 12px; margin-bottom: 28px; }
    .ob-card { display: grid; grid-template-columns: 64px 1fr auto; gap: 16px; align-items: center; background: #fff; border: 1px solid #e4e7ec; border-radius: 14px; padding: 16px 18px; }
    .ob-card--mine { border-color: #0378a6; box-shadow: 0 0 0 3px rgba(3,120,166,.08); }
    .ob-date { text-align: center; background: #eaf8fd; color: #035e82; border-radius: 10px; padding: 8px 0; line-height: 1.1; }
    .ob-date strong { display: block; font-size: 24px; }
    .ob-date span { font-size: 13px; text-transform: uppercase; letter-spacing: .04em; }
    .ob-course { font-size: 12px; font-weight: 600; color: #0378a6; text-transform: uppercase; letter-spacing: .03em; }
    .ob-body h3 { font-size: 17px; margin: 2px 0 4px; color: #101828; }
    .ob-meta { margin: 0; color: #475467; font-size: 14px; line-height: 1.5; }
    .ob-note { margin: 6px 0 0; font-size: 13px; color: #667085; }
    .ob-actions { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; text-align: right; }
    .ob-btn { white-space: nowrap; }
    .ob-seats { font-size: 13px; font-weight: 600; color: #067647; }
    .ob-seats.is-low { color: #b54708; }
    .ob-seats.is-full { color: #b42318; }
    .ob-why { font-size: 13px; color: #667085; max-width: 220px; }
    .ob-link { background: none; border: 0; padding: 0; color: #b42318; font-size: 13px; text-decoration: underline; cursor: pointer; }
    .ob-alert { border-radius: 10px; padding: 12px 16px; margin-bottom: 18px; font-size: 15px; }
    .ob-alert--ok { background: #ecfdf3; color: #05603a; border: 1px solid #abefc6; }
    .ob-alert--full { background: #fff6ed; color: #93370d; border: 1px solid #fedf89; }
    .ob-alert--full strong { display: block; font-size: 16px; }
    .ob-card.is-full { background: #fcfcfd; }
    .ob-card.is-full .ob-date { background: #f2f4f7; color: #667085; }
    .ob-full-badge { display: inline-block; background: #fef3f2; color: #b42318; border: 1px solid #fecdca; border-radius: 99px; padding: 3px 10px; font-size: 13px; font-weight: 700; }
    .ob-alert--error { background: #fef3f2; color: #b42318; border: 1px solid #fecdca; }
    @media (max-width: 640px) {
        .ob-card { grid-template-columns: 52px 1fr; }
        .ob-actions { grid-column: 1 / -1; align-items: stretch; text-align: left; }
        .ob-why { max-width: none; }
    }
</style>
@endsection
