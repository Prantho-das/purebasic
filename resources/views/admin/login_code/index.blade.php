@extends('layouts.admin')
{{-- Login code (OTP after the password): for everyone, by batch, by student. Rules: App\Support\LoginCode. --}}
@section('content')
    @component('admin.components.page-header', [
        'title' => 'Login code',
        'sub' => 'The SMS / e-mail code students type after their password. Registration always checks the phone number with a code.',
    ])
        <a href="{{ route('admin.devices') }}" class="btn btn-secondary btn-sm">Student devices</a>
    @endcomponent

    @include('admin.inc.flash')

    {{-- Everyone --}}
    <section class="ad-card" aria-labelledby="lc-all">
        <div class="ad-card__body ad-switch-row">
            <div>
                <h2 class="ad-card__title mb-1" id="lc-all">For everyone
                    @include('admin.components.chip', $enabled ? ['tone' => 'success', 'label' => 'On'] : ['tone' => 'warning', 'label' => 'Off'])</h2>
                <p class="ad-cell-sub mb-0">
                    @if($enabled)
                        Students get a code after their password, except the batches and students below.
                    @else
                        Nobody gets a code: students log in with their password only. The batch and student settings below wait until you turn it on again.
                    @endif
                </p>
            </div>
            @if($canManage)
                <form method="post" action="{{ route('admin.login-code.update') }}"
                      data-confirm="{{ $enabled ? 'Turn off login codes for everyone? Students then log in with their password only.' : 'Turn on login codes again?' }}"
                      data-confirm-label="{{ $enabled ? 'Turn off' : 'Turn on' }}">
                    @csrf
                    <input type="hidden" name="enabled" value="{{ $enabled ? '0' : '1' }}">
                    <button type="submit" class="btn {{ $enabled ? 'btn-secondary' : 'btn-primary' }} btn-sm">{{ $enabled ? 'Turn off for everyone' : 'Turn on' }}</button>
                </form>
            @endif
        </div>
    </section>

    {{-- Batches --}}
    <section class="ad-card" aria-labelledby="lc-batches">
        <div class="ad-card__head">
            <h2 class="ad-card__title" id="lc-batches">Batches without a code <span class="ad-tabs__n">{{ count($offBatches) }}</span></h2>
        </div>
        <div class="ad-card__body">
            <p class="ad-cell-sub">Students of a ticked batch log in without a code while their enrolment there is approved and running.</p>
            <form method="post" action="{{ route('admin.login-code.update') }}">
                @csrf
                <input type="hidden" name="batches_sent" value="1">
                <input type="search" class="form-control form-control-sm mb-2" placeholder="Find a batch" data-lc-filter style="max-width:320px" aria-label="Find a batch">
                <div class="lc-batches" data-lc-list>
                    @foreach($batches as $b)
                        @php($on = in_array((int) $b->id, $offBatches, true))
                        <label class="lc-batch {{ $on ? 'is-on' : '' }}" data-lc-name="{{ strtolower($b->plan) }}">
                            <input type="checkbox" name="batches[]" value="{{ $b->id }}" @if($on) checked @endif @unless($canManage) disabled @endunless>
                            <span>{{ $b->plan ?: 'Batch #' . $b->id }}
                                <small>{{ number_format($running[$b->id] ?? 0) }} running @unless((int) $b->status) · hidden batch @endunless</small></span>
                        </label>
                    @endforeach
                </div>
                @if($canManage)<button type="submit" class="btn btn-primary btn-sm mt-3">Save batches</button>@endif
            </form>
        </div>
    </section>

    {{-- Students --}}
    <section class="ad-card" aria-labelledby="lc-students">
        <div class="ad-card__head">
            <h2 class="ad-card__title" id="lc-students">Students without a code <span class="ad-tabs__n">{{ number_format($students->total()) }}</span></h2>
        </div>
        <form class="ad-filters" method="get" action="{{ route('admin.login-code') }}">
            <div class="ad-filters__field ad-filters__field--grow">
                <label for="lc-q">Student</label>
                <input id="lc-q" class="form-control" type="search" name="q" value="{{ $q }}" placeholder="ID, name, mobile or e-mail">
            </div>
            <div class="ad-filters__actions">
                <button type="submit" class="btn btn-primary">Find</button>
                @if($q !== '')<a class="btn btn-secondary" href="{{ route('admin.login-code') }}">Clear</a>@endif
            </div>
        </form>
        <p class="ad-cell-sub px-3">To turn it off for another student, open the student and use “Turn off login code”.</p>
        @if($students->isEmpty())
            @include('admin.components.empty-state', ['icon' => 'fa-key', 'title' => $q !== '' ? 'Nothing matches' : 'Every student gets a login code'])
        @else
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>Student</th><th>Mobile</th><th class="ad-col-actions"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                    @foreach($students as $s)
                        <tr>
                            <td><a class="ad-cell-main" href="{{ route('admin.student', $s->id) }}">{{ $s->name ?: 'No name' }}</a>
                                <div class="ad-cell-sub tabular">ID {{ $s->student_id ?: sprintf('%06d', $s->id) }}</div></td>
                            <td class="tabular">{{ $s->mobile }}</td>
                            <td class="ad-col-actions">
                                @if($canManage)
                                    <a data-post href="{{ url('/admin/enable/otpRequired/' . $s->id) }}?back=login-code" class="btn btn-secondary btn-sm"
                                       data-confirm="Send {{ $s->name ?: 'this student' }} a login code again?" data-confirm-label="Turn on">Turn on code</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($students->hasPages())
                <div class="ad-pager">
                    <span class="tabular">{{ number_format($students->firstItem()) }}–{{ number_format($students->lastItem()) }} of {{ number_format($students->total()) }}</span>
                    {{ $students->links() }}
                </div>
            @endif
        @endif
    </section>

    <style>
        .lc-batches { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 6px; max-height: 420px; overflow: auto; padding: 2px; }
        .lc-batch { display: flex; gap: 8px; align-items: flex-start; border: 1px solid #e3e8ef; border-radius: 8px; padding: 8px 10px; margin: 0; cursor: pointer; font-weight: 400; }
        .lc-batch.is-on, .lc-batch:has(input:checked) { border-color: #0378a6; background: #eaf8fd; }
        .lc-batch input { margin-top: 3px; }
        .lc-batch small { display: block; color: #5b6675; font-size: 12px; }
    </style>
    <script>
        (function () {
            var f = document.querySelector('[data-lc-filter]');
            if (!f) return;
            f.addEventListener('input', function () {
                var q = f.value.trim().toLowerCase();
                document.querySelectorAll('[data-lc-list] [data-lc-name]').forEach(function (el) {
                    el.hidden = q !== '' && el.getAttribute('data-lc-name').indexOf(q) === -1;
                });
            });
        })();
    </script>
@endsection
