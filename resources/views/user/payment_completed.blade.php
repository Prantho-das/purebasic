@extends('layouts.register')
@section('content')
    <link rel="stylesheet" href="{{ asset('assets/css/payment-completed.css') }}?v={{ @filemtime(public_path('assets/css/payment-completed.css')) }}">

    @php
        $wa = '<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M17.47 14.38c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.79-1.47-1.76-1.65-2.05-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.5h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.3 1.27.49 1.7.63.71.23 1.36.2 1.88.12.57-.09 1.75-.72 2-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35M12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.31l-.34-.2-3.57.93.95-3.48-.22-.36a9.4 9.4 0 0 1-1.44-5.02c0-5.2 4.23-9.43 9.44-9.43a9.4 9.4 0 0 1 9.43 9.44c0 5.2-4.23 9.43-9.44 9.43m8.03-17.46A11.27 11.27 0 0 0 12.05.72C5.8.72.7 5.8.7 12.07c0 2 .52 3.95 1.52 5.67L.6 23.62l6.02-1.58a11.33 11.33 0 0 0 5.42 1.38h.01c6.26 0 11.35-5.09 11.35-11.35 0-3.03-1.18-5.88-3.32-8.03"/></svg>';
        $day = function ($d) { return $d ? $d->format('j M Y') : null; };
    @endphp

    <main class="pc-page">
        <div class="pc-wrap">
            <section class="pc-card" aria-labelledby="pc-title">
                <div class="pc-head">
                    <span class="pc-tick" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
                    <h1 id="pc-title">Payment successful</h1>
                    @if($done)
                        <p>You are now enrolled in <strong>{{ $done->name }}</strong>.</p>
                    @else
                        <p>Thank you. Your enrolment is being activated.</p>
                    @endif
                </div>

                @if($done)
                    <dl class="pc-details">
                        <div><dt>Course</dt><dd>{{ $done->name }}</dd></div>
                        @if($done->end)
                            <div>
                                <dt>Access</dt>
                                <dd>{{ $done->start ? $day($done->start) . ' – ' : 'Until ' }}{{ $day($done->end) }}
                                    @if($done->days)<span class="pc-sub">{{ $done->days }} {{ $done->days === 1 ? 'day' : 'days' }} left</span>@endif
                                </dd>
                            </div>
                        @endif
                        @if(!is_null($done->paid))
                            <div><dt>Amount paid</dt><dd>৳{{ number_format($done->paid, $done->paid == floor($done->paid) ? 0 : 2) }}</dd></div>
                        @endif
                        @if($done->reference)
                            <div><dt>Transaction ID</dt><dd class="pc-mono">{{ $done->reference }}</dd></div>
                        @endif
                        @if($done->paidAt)
                            <div><dt>Paid on</dt><dd>{{ $done->paidAt->format('j M Y, g:i A') }}</dd></div>
                        @endif
                    </dl>

                    <div class="pc-actions">
                        @if($done->group)
                            <a class="pc-btn pc-btn--wa" href="{{ $done->group }}" target="_blank" rel="noopener">{!! $wa !!} Join the WhatsApp group</a>
                        @endif
                        <a class="pc-btn {{ $done->group ? 'pc-btn--ghost' : 'pc-btn--primary' }}" href="{{ url('batch/' . $done->batchId . '/subjects') }}">Start learning <i class="fa-regular fa-arrow-right" aria-hidden="true"></i></a>
                    </div>
                    @if($done->group)
                        <p class="pc-note">Join your batch’s group for class updates, schedules and discussion.</p>
                    @endif
                    @if($done->mobile)
                        <p class="pc-note">A confirmation was sent to {{ $done->mobile }}.</p>
                    @endif
                @else
                    <div class="pc-actions">
                        <a class="pc-btn pc-btn--primary" href="{{ $studentId ? url('/student/profile/' . $studentId . '#courses') : url('/home') }}">Go to my courses <i class="fa-regular fa-arrow-right" aria-hidden="true"></i></a>
                    </div>
                @endif
            </section>

            @if($done)
                <section class="pc-card pc-card--plain" aria-labelledby="pc-next">
                    <h2 id="pc-next">Everything in your course</h2>
                    <div class="pc-tiles">
                        <a class="pc-tile" href="{{ url('batch/' . $done->batchId . '/subjects') }}">
                            <i class="fa-regular fa-circle-play" aria-hidden="true"></i><span><b>Lectures</b>Watch the lecture videos</span></a>
                        <a class="pc-tile" href="{{ url('live/' . $done->batchId) }}">
                            <i class="fa-regular fa-video" aria-hidden="true"></i><span><b>Live class</b>Join the class on Zoom</span></a>
                        <a class="pc-tile" href="{{ url('exam_by_batch/' . $done->batchId) }}">
                            <i class="fa-regular fa-file-pen" aria-hidden="true"></i><span><b>Exams</b>Take the batch exams</span></a>
                        <a class="pc-tile" href="{{ url('exam/result') }}">
                            <i class="fa-regular fa-square-poll-vertical" aria-hidden="true"></i><span><b>Results</b>See your scores and ranks</span></a>
                    </div>
                    <p class="pc-note pc-note--left">Notices and discussion are on the home page and in <a href="{{ url('/student/profile/' . $studentId . '#courses') }}">My courses</a>.</p>
                </section>
            @endif

            <section class="pc-help" aria-label="Help">
                <a href="https://wa.me/8801874626253" target="_blank" rel="noopener" class="pc-help__item">
                    <i class="fa-regular fa-book" aria-hidden="true"></i>
                    <span><b>Order books from our bookstore</b>WhatsApp +880 1874-626253</span>
                </a>
                <a href="https://wa.me/8801673652555" target="_blank" rel="noopener" class="pc-help__item">
                    <i class="fa-regular fa-headset" aria-hidden="true"></i>
                    <span><b>Need help?</b>WhatsApp +880 1673-652555</span>
                </a>
            </section>
        </div>
    </main>
@endsection
