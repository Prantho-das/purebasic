@extends('layouts.register')
@section('title', 'Booking pass - Pure Basic')
@section('head')<meta name="robots" content="noindex, nofollow">@endsection
@section('content')
{{-- The booking pass a confirmation SMS links to. Opens without logging in: the link is the key. --}}
@php($OC = \App\Support\OfflineClasses::class)
@php($live = $d->status === 'booked')
@php($done = $OC::startsAt($d)->copy()->endOfDay()->isPast())

<section class="sp-section sp-soft">
    <div class="container op-wrap">
        @if (session('success'))<div class="op-alert" role="status">{{ session('success') }}</div>@endif

        <article class="op-pass {{ $live ? '' : 'is-off' }}" aria-labelledby="op-title">
            <header class="op-head">
                <span>PURE BASIC · Offline class</span>
                <strong id="op-title">{{ $live ? ($done ? 'Class over' : 'Seat booked') : 'Booking cancelled' }}</strong>
            </header>
            <div class="op-body">
                <p class="op-course">{{ $d->course }}</p>
                @if ($d->title)<h1 class="op-topic">{{ $d->title }}</h1>@endif
                <dl class="op-grid">
                    <div><dt>Date</dt><dd>{{ $OC::dateText($d) }}</dd></div>
                    <div><dt>Time</dt><dd>{{ $OC::timeText($d) }}</dd></div>
                    <div class="op-full"><dt>Venue</dt><dd>{{ $d->venue }}<br><span class="op-addr">{{ $d->address }}</span>
                        @if ($d->map_link)<br><a href="{{ $d->map_link }}" target="_blank" rel="noopener">Open in maps</a>@endif</dd></div>
                    <div><dt>Student</dt><dd>{{ $d->name }}</dd></div>
                    <div><dt>Student ID</dt><dd class="op-id">{{ $OC::studentIdText($d) }}</dd></div>
                    <div><dt>Booking no.</dt><dd>OB-{{ str_pad($d->id, 5, '0', STR_PAD_LEFT) }}</dd></div>
                    <div><dt>Booked</dt><dd>{{ \Carbon\Carbon::parse($d->created_at)->format('j M Y, g:i A') }}</dd></div>
                </dl>
                @if ($d->note)<p class="op-note">{{ $d->note }}</p>@endif
                @if ($live && !$done)<p class="op-hint">Show this pass at the entrance.</p>@endif
            </div>
        </article>

        <div class="op-foot">
            @if ($own)<a href="{{ route('offline.index') }}" class="sp-btn-ghost">My offline classes</a>@endif
            <button type="button" class="sp-btn-ghost" onclick="window.print()">Print</button>
        </div>
    </div>
</section>

<style>
    .op-wrap { max-width: 560px; }
    .op-alert { background: #ecfdf3; color: #05603a; border: 1px solid #abefc6; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; }
    .op-pass { background: #fff; border-radius: 18px; overflow: hidden; border: 1px solid #d0d5dd; box-shadow: 0 10px 30px rgba(16,24,40,.08); }
    .op-head { background: #0378a6; color: #fff; padding: 18px 22px; display: flex; flex-direction: column; gap: 2px; }
    .op-head span { font-size: 13px; opacity: .9; letter-spacing: .03em; }
    .op-head strong { font-size: 24px; }
    .op-pass.is-off .op-head { background: #98a2b3; }
    .op-pass.is-off .op-body { opacity: .6; }
    .op-body { padding: 20px 22px 22px; }
    .op-course { margin: 0; font-weight: 600; color: #0378a6; }
    .op-topic { font-size: 20px; margin: 4px 0 0; color: #101828; }
    .op-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px 18px; margin: 18px 0 0; }
    .op-grid .op-full { grid-column: 1 / -1; }
    .op-grid dt { font-size: 12px; color: #667085; font-weight: 500; text-transform: uppercase; letter-spacing: .04em; }
    .op-grid dd { margin: 2px 0 0; font-size: 16px; color: #101828; font-weight: 600; }
    .op-addr { font-weight: 400; color: #344054; white-space: pre-line; }
    .op-id { font-family: ui-monospace, Consolas, monospace; font-size: 18px; letter-spacing: .05em; }
    .op-note { margin: 18px 0 0; padding: 10px 12px; background: #f9fafb; border-radius: 8px; color: #475467; font-size: 14px; }
    .op-hint { margin: 16px 0 0; text-align: center; color: #667085; font-size: 14px; border-top: 1px dashed #d0d5dd; padding-top: 14px; }
    .op-foot { display: flex; gap: 10px; justify-content: center; margin-top: 18px; }
    @media print { header, footer, nav, .op-foot, .op-alert { display: none !important; } .op-pass { box-shadow: none; } }
</style>
@endsection
