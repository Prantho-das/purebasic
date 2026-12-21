@extends('layouts.admin')
{{-- A student's subscriptions: one card per batch (its newest enrolment), its renewal history, and the manual
     "record a payment / set the end date" form, posted to AdminController@update_subscription. --}}
@php
    $taka = function ($v) { return '৳' . number_format((float) $v); };
    $day = function ($v) { return $v && strpos((string) $v, '0000') !== 0 && ($d = \Carbon\Carbon::parse($v)) && $d->year >= 2000 ? $d->format('j M Y') : null; };
    $states = [
        'active' => ['success', 'Active'], 'expiring' => ['warning', 'Ends soon'], 'expired' => ['neutral', 'Expired'],
        'pending' => ['warning', 'Pending'], 'rejected' => ['neutral', 'Rejected'],
    ];
@endphp
@section('content')
    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">@foreach($errors->all() as $m)<div>{{ $m }}</div>@endforeach</div>
    @endif

    @include('admin.student_info._head')

    @if($canManage)
        <p><a href="{{ route('batch_student.create', ['student' => $s->id]) }}" class="btn btn-primary btn-sm">Enrol in a batch</a></p>
    @endif

    @if($enrolments->isEmpty())
        <section class="ad-card">
            @include('admin.components.empty-state', ['icon' => 'fa-user-check', 'title' => 'Not enrolled in any batch'])
        </section>
    @endif

    @foreach($enrolments as $e)
        @php($rows = $history->get($e->batch_id, collect()))
        <section class="ad-card ad-sub" aria-labelledby="sub-{{ $e->id }}">
            <div class="ad-card__head">
                <h2 class="ad-card__title" id="sub-{{ $e->id }}">{{ $e->plan ?: 'Batch #' . $e->batch_id }}</h2>
                @include('admin.components.chip', ['tone' => $states[$e->state][0], 'label' => $states[$e->state][1]])
                @if($canManage)
                    @if((int) $e->enroll_status === 1 && (!$e->subscription_end || \Carbon\Carbon::parse($e->subscription_end)->isFuture()))
                        <a data-post href="{{ route('admin.confirmations.one', $e->id) }}" class="btn btn-secondary btn-sm"
                           data-confirm="Send the enrolment confirmation (days of access and the WhatsApp group) to this student now?" data-confirm-label="Send"
                           title="Send the confirmation SMS again"><i class="fas fa-sms" aria-hidden="true"></i> Send confirmation</a>
                    @endif
                    <a href="{{ route('batch_student.edit', $e->id) }}" class="btn btn-secondary btn-sm">Edit details</a>
                @endif
            </div>
            <div class="ad-sub__facts">
                <div><span class="ad-sub__k">Period</span>
                    <span class="tabular">
                        @php($from = $day($e->subscription_start))
                        @php($to = $day($e->subscription_end))
                        @if($from && $to){{ $from }} – {{ $to }}@elseif($to)until {{ $to }}@else—@endif
                    </span>
                    @if($e->days_left !== null)<span class="ad-cell-sub tabular">{{ $e->days_left }} {{ str_plural('day', $e->days_left) }} left</span>@endif
                </div>
                <div><span class="ad-sub__k">Fee</span><span class="tabular">{{ $taka($e->payable ?: $e->fees) }}</span></div>
                <div><span class="ad-sub__k">Paid</span><span class="tabular">{{ $taka($e->paid) }}</span></div>
                <div><span class="ad-sub__k">Due</span>
                    @if($e->due > 0 && (int) $e->enroll_status === 1)
                        <a class="ad-warn-text tabular" href="{{ route('admin.dues.show', $e->id) }}">{{ $taka($e->due) }}</a>
                    @else
                        <span class="tabular {{ $e->due > 0 ? '' : 'ad-zero' }}">{{ $taka($e->due) }}</span>
                    @endif
                </div>
                <div><span class="ad-sub__k">Reference</span><span>{{ $e->reference ?: '—' }}</span></div>
            </div>

            @if($rows->isNotEmpty())
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <thead><tr><th>Recorded</th><th>Period</th><th class="num">Paid ৳</th><th>Reference</th><th>By</th></tr></thead>
                        <tbody>
                        @foreach($rows as $h)
                            <tr>
                                <td class="tabular ad-nowrap">{{ $day($h->created_at) ?: '—' }}</td>
                                <td class="tabular ad-nowrap">@if($day($h->subscription_start)){{ $day($h->subscription_start) }} – @endif{{ $day($h->subscription_end) ?: '—' }}</td>
                                <td class="num">{{ number_format((float) $h->paid) }}@if((float) $h->payable > 0)<div class="ad-cell-sub">of {{ number_format((float) $h->payable) }}</div>@endif</td>
                                <td>{{ $h->reference_id ?: '—' }}</td>
                                <td>{{ $h->by_name ?: '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if($canManage)
                <details class="ad-sub__form" @if($errors->any() && old('batch') == $e->batch_id) open @endif>
                    <summary>Record a payment or set the end date</summary>
                    <form method="post" action="{{ url('/admin/updateSubscription/user/' . $s->id . '/batch/' . $e->batch_id) }}" class="ad-form"
                          data-confirm="Update the subscription to {{ $e->plan ?: 'this batch' }}?" data-confirm-label="Update">
                        @csrf
                        <input type="hidden" name="batch" value="{{ $e->batch_id }}">
                        @php($runs = (int) $e->enroll_status === 1 && $e->subscription_end && \Carbon\Carbon::parse($e->subscription_end)->isFuture())
                        <div class="form-row">
                            <div class="form-group col-sm-6 col-lg-3">
                                <label for="d-{{ $e->id }}">Days</label>
                                <input id="d-{{ $e->id }}" name="addition" type="number" min="1" max="3650" class="form-control" value="{{ old('batch') == $e->batch_id ? old('addition') : '' }}">
                            </div>
                            <div class="form-group col-sm-6 col-lg-3">
                                <label for="p-{{ $e->id }}">Paid ৳ <span class="text-muted">(optional)</span></label>
                                <input id="p-{{ $e->id }}" name="paid" type="number" min="0" step="any" class="form-control" value="{{ old('batch') == $e->batch_id ? old('paid') : '' }}">
                            </div>
                            <div class="form-group col-sm-6 col-lg-3">
                                <label for="f-{{ $e->id }}">Fee ৳ <span class="text-muted">(optional)</span></label>
                                <input id="f-{{ $e->id }}" name="fees" type="number" min="0" step="any" class="form-control" placeholder="{{ (float) $e->fees ? number_format((float) $e->fees, 0, '.', '') : '' }}" value="{{ old('batch') == $e->batch_id ? old('fees') : '' }}">
                            </div>
                            <div class="form-group col-sm-6 col-lg-3">
                                <label for="r-{{ $e->id }}">Reference <span class="text-muted">(optional)</span></label>
                                <input id="r-{{ $e->id }}" name="reference" type="text" maxlength="255" class="form-control" value="{{ old('batch') == $e->batch_id ? old('reference') : '' }}">
                            </div>
                        </div>
                        @if($runs)
                            <fieldset class="form-group mb-2">
                                <legend class="col-form-label pt-0" style="font-size:inherit">Count the days from</legend>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="fe-{{ $e->id }}" name="from" value="end" class="custom-control-input" @if(old('batch') != $e->batch_id || old('from', 'end') === 'end') checked @endif>
                                    <label class="custom-control-label" for="fe-{{ $e->id }}">The current end, {{ $day($e->subscription_end) }} <span class="text-muted">(renewal: no days lost)</span></label>
                                </div>
                                <div class="custom-control custom-radio custom-control-inline">
                                    <input type="radio" id="ft-{{ $e->id }}" name="from" value="today" class="custom-control-input" @if(old('batch') == $e->batch_id && old('from') === 'today') checked @endif>
                                    <label class="custom-control-label" for="ft-{{ $e->id }}">Today <span class="text-muted">(to correct or shorten)</span></label>
                                </div>
                            </fieldset>
                        @endif
                        <p class="form-text text-muted ad-sub__help">
                            Days only: the subscription is activated and ends that many days after the chosen start{{ $runs ? '' : ' (today)' }}.
                            With a paid amount: a new period of that many days is added, the enrolment's fee and paid amount are replaced,
                            and a line is added to the history above. A blank fee keeps the current one.
                        </p>
                        <div class="custom-control custom-checkbox mb-3">
                            <input type="hidden" name="notify" value="0">
                            <input type="checkbox" id="n-{{ $e->id }}" name="notify" value="1" class="custom-control-input" @if(old('batch') != $e->batch_id || old('notify') === '1') checked @endif>
                            <label class="custom-control-label" for="n-{{ $e->id }}">Send confirmation message <span class="text-muted">(days of access and the batch’s WhatsApp group)</span></label>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">Update subscription</button>
                    </form>
                </details>
            @endif
        </section>
    @endforeach

    @if($older > 0)
        <p class="ad-cell-sub">{{ $older }} older {{ str_plural('enrolment', $older) }} to the same {{ str_plural('batch', $older) }} {{ $older === 1 ? 'is' : 'are' }} listed on the <a href="{{ route('admin.student', $s->id) }}">overview</a>.</p>
    @endif
@endsection
