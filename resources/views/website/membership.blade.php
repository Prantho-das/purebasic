@extends('layouts.register')

{{--
    Payment step after Enroll → Your details (StudentController@payment): pick a package, pay with bKash.
    The form posts payerReference "{student}_bdId_{option}_{fee}"; BkashController@createPayment looks the
    real price up again, so nothing here decides the amount.
--}}

@section('content')
    <link rel="stylesheet" href="{{ asset('assets/css/student-profile.css') }}">
    @php
        $options = collect($selectBatchDuration)->map(function ($o) {
            $fee = is_numeric($o->bd_fee) ? (float) $o->bd_fee : 0;
            $end = !empty($o->subscription_end) ? \Carbon\Carbon::parse($o->subscription_end) : null;
            $days = (int) $o->bd_duration;
            if ($end) {
                $length = 'Until ' . $end->format('j M Y');
            } elseif ($days >= 365 && $days % 365 === 0) {
                $length = ($days / 365) . ' ' . str_plural('year', $days / 365);
            } elseif ($days >= 30 && $days % 30 === 0) {
                $length = ($days / 30) . ' ' . str_plural('month', $days / 30);
            } else {
                $length = $days . ' ' . str_plural('day', $days);
            }
            return (object) ['id' => $o->bd_id, 'fee' => $fee, 'length' => $length, 'info' => trim((string) $o->information),
                             'payable' => $fee > 0 && (!$end || $end->isFuture())];
        });
        $payable = $options->where('payable', true);
        $preselect = $payable->count() === 1 ? $payable->first()->id : null;
        $money = function ($v) { return '৳' . number_format($v, $v == floor($v) ? 0 : 2); };
        $activeUntil = ($enrolment && (int) $enrolment->enroll_status === 1 && $enrolment->subscription_end
                        && \Carbon\Carbon::parse($enrolment->subscription_end)->isFuture())
            ? \Carbon\Carbon::parse($enrolment->subscription_end) : null;
    @endphp

    <div class="student-profile-page ui-page">
        <div class="profile-body">
            <div class="container">
                <div class="ui-wrap">
                    <a class="ui-back" href="{{ url('/updateInfo/' . $userId . '/batch/' . $batchId) }}"><i class="fa-regular fa-arrow-left"></i> Back</a>

                    <ol class="ui-steps" aria-label="Enrolment steps">
                        <li class="is-done"><span><i class="fa-solid fa-check"></i></span> Enroll</li>
                        <li class="is-done"><span><i class="fa-solid fa-check"></i></span> Your details</li>
                        <li class="is-current" aria-current="step"><span>3</span> Payment</li>
                    </ol>

                    <div class="profile-card ui-card">
                        <div class="ui-course">
                            <div class="ui-course-icon"><i class="fa-regular fa-graduation-cap"></i></div>
                            <div class="ui-course-text">
                                <span>Paying for</span>
                                <strong>{{ $batch_info->plan }}</strong>
                            </div>
                        </div>

                        @if ($activeUntil)
                            <div class="ui-note ui-note-ok"><i class="fa-regular fa-circle-check"></i> You already have access until {{ $activeUntil->format('j M Y') }}. A new package adds its time after that date, so you lose no days by renewing early.</div>
                        @endif

                        @if ($payable->isEmpty())
                            <div class="ui-form">
                                <div class="ui-empty">
                                    <i class="fa-regular fa-calendar-xmark"></i>
                                    <h1 class="ui-title">Online payment is not open for this course yet</h1>
                                    <p class="ui-sub mb-3">Please contact us and we will help you enroll.</p>
                                    <a href="{{ url('/contact') }}" class="btn-save-profile ui-submit" style="max-width:260px;margin:0 auto">Contact us <i class="fa-regular fa-arrow-right"></i></a>
                                </div>
                            </div>
                        @else
                            <form action="{{ url('bkash-create') }}" method="post" class="profile-form ui-form" id="ui-pay">
                                @csrf
                                <h1 class="ui-title">Choose your package</h1>
                                <p class="ui-sub">Your course is unlocked as soon as the bKash payment is complete.</p>

                                <fieldset class="ui-options">
                                    <legend class="sr-only">Package</legend>
                                    @foreach ($options as $o)
                                        <label class="ui-option{{ $o->payable ? '' : ' is-disabled' }}">
                                            <input type="radio" name="payerReference" value="{{ $userId . '_bdId_' . $o->id . '_' . $o->fee }}"
                                                   data-fee="{{ $money($o->fee) }}" @if (!$o->payable) disabled @endif
                                                   @if ($preselect === $o->id) checked @endif required>
                                            <span class="ui-radio" aria-hidden="true"></span>
                                            <span class="ui-option-text">
                                                <strong>{{ $o->length }}</strong>
                                                @if ($o->info !== '')<small>{{ $o->info }}</small>@endif
                                                @if (!$o->payable)<small>Not available</small>@endif
                                            </span>
                                            <span class="ui-option-price">{{ $o->fee > 0 ? $money($o->fee) : 'Free' }}</span>
                                        </label>
                                    @endforeach
                                </fieldset>

                                <div class="ui-total"><span>Total</span><strong id="ui-total">{{ $preselect ? $money($payable->first()->fee) : '—' }}</strong></div>

                                <button type="submit" class="btn-save-profile ui-submit ui-bkash" id="ui-pay-btn" @if (!$preselect) disabled @endif>
                                    <span id="ui-pay-label">{{ $preselect ? 'Pay ' . $money($payable->first()->fee) . ' with bKash' : 'Choose a package' }}</span> <i class="fa-regular fa-arrow-right"></i>
                                </button>
                                <p class="ui-secure"><i class="fa-solid fa-shield-check"></i> You will pay on bKash's secure page. Keep the transaction ID until your course shows as active.</p>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('website.partials.enrol_styles')

    <script>
    (function () {
        var form = document.getElementById('ui-pay');
        if (!form) return;
        var btn = document.getElementById('ui-pay-btn'), label = document.getElementById('ui-pay-label'), total = document.getElementById('ui-total');
        function update() {
            var picked = form.querySelector('input[name="payerReference"]:checked');
            form.querySelectorAll('.ui-option').forEach(function (o) { o.classList.toggle('is-checked', !!o.querySelector('input:checked')); });
            btn.disabled = !picked;
            label.textContent = picked ? 'Pay ' + picked.dataset.fee + ' with bKash' : 'Choose a package';
            total.textContent = picked ? picked.dataset.fee : '—';
        }
        form.addEventListener('change', update);
        form.addEventListener('submit', function () {
            // one bKash payment per click
            setTimeout(function () { btn.disabled = true; label.textContent = 'Opening bKash…'; }, 0);
        });
        window.addEventListener('pageshow', update);   // back from bKash: the button works again
        update();
    })();
    </script>
@endsection
