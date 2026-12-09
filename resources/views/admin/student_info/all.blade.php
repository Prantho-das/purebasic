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

    {{-- Codes requested in the last 15 minutes; filled and refreshed by the script below. --}}
    <section class="ad-card ad-otp-live" data-otp-live hidden aria-live="polite" aria-labelledby="otp-live-title">
        <div class="ad-card__head">
            <h2 class="ad-card__title" id="otp-live-title"><span class="ad-live-dot" aria-hidden="true"></span>Waiting for a login code</h2>
            <span class="ad-cell-sub">last 15 minutes</span>
        </div>
        <ul class="ad-otp-live__list" data-otp-live-list></ul>
    </section>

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
                        <th title="The code sent by SMS or e-mail at sign-in; it disappears once the student enters it. Updates live.">Login code</th>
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
                            <td class="ad-nowrap"><span class="ad-otp" data-otp-id="{{ $s->id }}">@if($s->otp !== null){{ str_pad((string) $s->otp, 4, '0', STR_PAD_LEFT) }}@else<span class="ad-zero">—</span>@endif</span></td>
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

@section('admin_js')
<script>
(function () {
    // Poll the login codes every 4 seconds while the tab is visible; no page reload.
    var url = @json(route('admin.students.otps'));
    var cells = {};
    document.querySelectorAll('[data-otp-id]').forEach(function (el) { cells[el.getAttribute('data-otp-id')] = el; });
    var ids = Object.keys(cells).join(',');
    var live = document.querySelector('[data-otp-live]');
    var list = document.querySelector('[data-otp-live-list]');
    var busy = false;

    function setCell(el, code) {
        var shown = el.hasAttribute('data-code') ? el.getAttribute('data-code') : (el.querySelector('.ad-zero') ? '' : el.textContent.trim());
        el.setAttribute('data-code', code || '');
        if ((code || '') === shown) { return; }
        el.innerHTML = '';
        if (code) { el.textContent = code; } else { var z = document.createElement('span'); z.className = 'ad-zero'; z.textContent = '—'; el.appendChild(z); }
        el.classList.remove('is-new'); void el.offsetWidth; el.classList.add('is-new');
    }
    function renderRecent(rows) {
        live.hidden = rows.length === 0;
        list.innerHTML = '';
        rows.forEach(function (r) {
            var li = document.createElement('li');
            var a = document.createElement('a'); a.href = r.url; a.className = 'ad-cell-main'; a.textContent = r.name;
            var sub = document.createElement('span'); sub.className = 'ad-cell-sub tabular'; sub.textContent = (r.mobile ? r.mobile + ' · ' : '') + r.ago;
            var who = document.createElement('div'); who.appendChild(a); who.appendChild(sub);
            var code = document.createElement('span'); code.className = 'ad-otp ad-otp--big'; code.textContent = r.otp;
            li.appendChild(who); li.appendChild(code);
            list.appendChild(li);
        });
    }
    function tick() {
        if (busy || document.hidden) { return; }
        busy = true;
        fetch(url + '?ids=' + encodeURIComponent(ids), { credentials: 'same-origin', headers: { 'Accept': 'application/json' }, cache: 'no-store' })
            .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
            .then(function (data) {
                Object.keys(cells).forEach(function (id) { setCell(cells[id], data.codes[id] || null); });
                renderRecent(data.recent || []);
            })
            .catch(function () {})
            .then(function () { busy = false; });
    }
    tick();
    setInterval(tick, 4000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { tick(); } });
})();
</script>
@endsection
