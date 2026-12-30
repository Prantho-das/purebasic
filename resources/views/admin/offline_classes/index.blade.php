@extends('layouts.admin')
{{-- Admin → Courses → Offline classes: settings, and the classes with their seats (App\Support\OfflineClasses). --}}
@php
    $err = function ($f) use ($errors) { return $errors->has($f) ? ' is-invalid' : ''; };
    $msg = function ($f) use ($errors) { return $errors->has($f) ? '<div class="invalid-feedback d-block">' . e($errors->first($f)) . '</div>' : ''; };
    $chosen = array_map('intval', (array) old('courses', $courses));
    $names = $batches->whereIn('id', $courses)->pluck('plan')->all();
@endphp
@section('content')
    @component('admin.components.page-header', ['title' => 'Offline classes',
        'sub' => 'Classes at a venue that students of chosen courses book online. Each booking gets an SMS with a link to their booking pass.'])
        @if($courses)
            <a href="{{ route('admin.offline-classes.create') }}" class="btn btn-primary btn-sm"><i class="fas fa-plus" aria-hidden="true"></i> Add a class</a>
        @endif
    @endcomponent

    @include('admin.inc.flash')
    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <p class="ad-cell-sub">Students book at <a href="{{ url('/offline-classes') }}" target="_blank" rel="noopener">{{ url('/offline-classes') }}</a>
        (also linked from their profile). Add it to the header menu in Website content → Menus if you like.</p>

    <nav class="ad-tabs" aria-label="Classes">
        <a href="{{ route('admin.offline-classes.index') }}" @unless($past) aria-current="page" @endunless>Upcoming <span class="ad-tabs__n">{{ $counts['upcoming'] }}</span></a>
        <a href="{{ route('admin.offline-classes.index', ['show' => 'past']) }}" @if($past) aria-current="page" @endif>Past <span class="ad-tabs__n">{{ $counts['past'] }}</span></a>
    </nav>

    <section class="ad-card">
        @if($classes->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-chalkboard-teacher',
                'title' => $past ? 'No past classes' : 'No upcoming classes',
                'text' => $courses ? ($past ? null : 'Add a class: date, time, venue and seats.') : 'First choose the courses that have offline classes, below.'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>Class</th><th>Course</th><th>Venue</th><th>Seats</th><th>Booking</th><th class="ad-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                    @foreach($classes as $c)
                        @php($t = $taken[$c->id] ?? 0)
                        <tr>
                            <td class="ad-nowrap"><a class="ad-cell-main" href="{{ route('admin.offline-classes.show', $c->id) }}">{{ \App\Support\OfflineClasses::dateText($c) }}</a>
                                <div class="ad-cell-sub">{{ \App\Support\OfflineClasses::timeText($c) }}@if($c->title) · {{ $c->title }}@endif</div></td>
                            <td style="max-width:220px">{{ $c->course ?: 'Batch #' . $c->batch_id }}</td>
                            <td style="max-width:240px">{{ $c->venue }}<div class="ad-cell-sub">{{ \Illuminate\Support\Str::limit($c->address, 60) }}</div></td>
                            <td class="tabular ad-nowrap"><strong>{{ $t }}</strong> / {{ $c->seats }}
                                <div class="oc-meter" aria-hidden="true"><span style="width:{{ min(100, round($t * 100 / max(1, $c->seats))) }}%"></span></div></td>
                            <td>
                                @if($past)
                                    @include('admin.components.chip', ['tone' => 'neutral', 'label' => 'Done'])
                                @elseif(!(int) $c->is_open)
                                    @include('admin.components.chip', ['tone' => 'warning', 'label' => 'Closed'])
                                @elseif($t >= $c->seats)
                                    @include('admin.components.chip', ['tone' => 'danger', 'label' => 'Seat limit full'])
                                    <div class="ad-cell-sub">Booking off</div>
                                @else
                                    @include('admin.components.chip', ['tone' => 'success', 'label' => 'Open'])
                                @endif
                            </td>
                            <td class="ad-col-actions ad-nowrap">
                                <a href="{{ route('admin.offline-classes.show', $c->id) }}" class="btn btn-secondary btn-sm">Bookings</a>
                                <a href="{{ route('admin.offline-classes.edit', $c->id) }}" class="btn btn-secondary btn-sm">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($classes->hasPages())<div class="ad-pager">{{ $classes->links() }}</div>@endif
        @endif
    </section>

    <form method="post" action="{{ route('admin.offline-classes.settings') }}" class="ad-grid-main mt-3" novalidate>
        @csrf
        <section class="ad-card">
            <div class="ad-card__head"><h2 class="ad-card__title">Courses with offline classes <span class="ad-tabs__n">{{ count($courses) }}</span></h2></div>
            <div class="ad-card__body">
                <p class="ad-cell-sub">Students whose enrolment in a ticked course is approved and running can book its classes.
                    @if($names) Now: {{ implode(', ', $names) }}. @endif</p>
                <input type="search" class="form-control form-control-sm mb-2" placeholder="Find a course" data-oc-filter style="max-width:320px" aria-label="Find a course">
                <div class="oc-batches" data-oc-list>
                    @foreach($batches as $b)
                        <label class="oc-batch" data-name="{{ strtolower($b->plan) }}">
                            <input type="checkbox" name="courses[]" value="{{ $b->id }}" @if(in_array((int) $b->id, $chosen, true)) checked @endif>
                            <span>{{ $b->plan ?: 'Batch #' . $b->id }}<small>{{ number_format($b->running) }} running @unless((int) $b->status) · hidden @endunless</small></span>
                        </label>
                    @endforeach
                </div>
            </div>
        </section>
        <section class="ad-card">
            <div class="ad-card__head"><h2 class="ad-card__title">Booking</h2></div>
            <div class="ad-card__body">
                <div class="oc-rule">
                    <strong>Seat limit only</strong>
                    Each class has its own seat limit (30 unless you change it). A student books a class once.
                    When every seat is taken, booking turns off by itself and students see “Seat limit full”.
                    If a booking is cancelled, the seat opens again.
                </div>
                <div class="custom-control custom-checkbox mb-3">
                    <input type="checkbox" class="custom-control-input" id="oc-cancel" name="student_cancel" value="1" @if($errors->any() ? old('student_cancel') : $cancel) checked @endif>
                    <label class="custom-control-label font-weight-normal" for="oc-cancel">Students may cancel their booking until the day before the class</label>
                </div>
                <div class="form-group">
                    <label for="oc-sms">Confirmation SMS</label>
                    <textarea id="oc-sms" name="sms" rows="6" maxlength="600" class="form-control{{ $err('sms') }}">{{ old('sms', $sms) }}</textarea>
                    {!! $msg('sms') !!}
                    <small class="form-text text-muted">Filled in for each booking: {{ implode(' ', \App\Support\OfflineClasses::SMS_TAGS) }}. {link} opens the booking pass with the full address. Bangla text takes 70 characters an SMS, English 160.</small>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Save settings</button>
            </div>
        </section>
    </form>

    <style>
        .oc-batches { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 6px; max-height: 360px; overflow: auto; padding: 2px; }
        .oc-batch { display: flex; gap: 8px; align-items: flex-start; border: 1px solid #e3e8ef; border-radius: 8px; padding: 8px 10px; margin: 0; cursor: pointer; font-weight: 400; }
        .oc-batch:has(input:checked) { border-color: #0378a6; background: #eaf8fd; }
        .oc-batch input { margin-top: 3px; }
        .oc-batch small { display: block; color: #5b6675; font-size: 12px; }
        .oc-rule { background: #f5f8fb; border: 1px solid #e3e8ef; border-radius: 8px; padding: 10px 12px; margin-bottom: 14px; font-size: 14px; color: #344054; }
        .oc-rule strong { display: block; color: #101828; margin-bottom: 2px; }
        .oc-meter { width: 80px; height: 5px; background: #eef2f6; border-radius: 99px; overflow: hidden; margin-top: 4px; }
        .oc-meter span { display: block; height: 100%; background: #0378a6; }
    </style>
    <script>
        (function () {
            var f = document.querySelector('[data-oc-filter]');
            f.addEventListener('input', function () {
                var q = f.value.trim().toLowerCase();
                document.querySelectorAll('[data-oc-list] [data-name]').forEach(function (el) { el.hidden = q !== '' && el.getAttribute('data-name').indexOf(q) === -1; });
            });
        })();
    </script>
@endsection
